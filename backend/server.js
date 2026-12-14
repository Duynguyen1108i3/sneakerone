const path = require("path");
require("dotenv").config({ path: path.join(__dirname, ".env") });
require("dotenv").config();

const bcrypt = require("bcryptjs");
const cors = require("cors");
const express = require("express");
const helmet = require("helmet");
const rateLimit = require("express-rate-limit");
const mongoose = require("mongoose");
const morgan = require("morgan");
const CartItem = require("./models/CartItem");
const ContactMessage = require("./models/ContactMessage");
const User = require("./models/User");
const authRoutes = require("./routes/authRoutes");
const productRoutes = require("./routes/productRoutes");
const cartRoutes = require("./routes/cartRoutes");
const orderRoutes = require("./routes/orderRoutes");
const wishlistRoutes = require("./routes/wishlistRoutes");
const notFound = require("./middleware/notFound");
const errorHandler = require("./middleware/errorHandler");
const {
    scanLabDirectory,
    readLabSource,
    startPhpServer,
    stopPhpServer,
    createLabMiddleware
} = require("./utils/labServer");

const app = express();
const PORT = process.env.PORT || 5000;
const API_PREFIXES = ["/api", "/register", "/login", "/me", "/products", "/cart", "/order", "/orders", "/wishlist", "/contact"];

async function connectDatabase() {
    if (!process.env.MONGODB_URI?.trim()) {
        throw new Error("MONGODB_URI is required.");
    }
    await mongoose.connect(process.env.MONGODB_URI);
    await CartItem.init();
    console.log("Connected to MongoDB using MONGODB_URI.");
}

async function provisionAdmin() {
    const email = process.env.ADMIN_EMAIL?.trim().toLowerCase();
    const password = process.env.ADMIN_PASSWORD;
    if (!email || !password) {
        return;
    }

    const existingUser = await User.findOne({ email });
    if (!existingUser) {
        await User.create({ name: "TOXI Admin", email, password: await bcrypt.hash(password, 10), role: "admin" });
    }
}

app.use(cors());
app.use(helmet({ contentSecurityPolicy: false }));
app.use(morgan("dev"));
app.use("/thweb", createLabMiddleware());
app.use("/labth", (req, res) => res.redirect(307, `/thweb${req.url}`));
app.use(rateLimit({
    windowMs: 15 * 60 * 1000,
    max: 250,
    standardHeaders: true,
    legacyHeaders: false
}));
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

app.use("/images", express.static(path.join(__dirname, "../frontend/images")));
app.use(express.static(path.join(__dirname, "../frontend")));

app.get("/api/labs", (req, res) => {
    res.json(scanLabDirectory());
});

app.get("/api/labs/source", (req, res) => {
    const source = readLabSource(req.query.file);
    if (source === null) {
        return res.status(404).json({ message: "Không tìm thấy mã nguồn bài lab." });
    }
    return res.json({ source });
});

app.use(authRoutes);
app.use(productRoutes);
app.use(cartRoutes);
app.use(orderRoutes);
app.use(wishlistRoutes);

app.post("/contact", async (req, res, next) => {
    const { firstName, lastName, email, subject, message } = req.body || {};
    if (typeof email !== "string" || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())
        || typeof message !== "string" || !message.trim()) {
        return res.status(400).json({ message: "A valid email and message are required." });
    }

    try {
        await ContactMessage.create({ firstName, lastName, email, subject, message });
        res.status(201).json({ message: "Your message has been saved." });
    } catch (error) {
        if (error instanceof mongoose.Error.ValidationError || error instanceof mongoose.Error.CastError) {
            return res.status(400).json({ message: "Please check the contact form fields." });
        }
        next(error);
    }
});

app.get("/", (req, res) => {
    res.sendFile(path.join(__dirname, "../frontend/index.html"));
});

app.use((req, res, next) => {
    const isApiRoute = API_PREFIXES.some((prefix) => req.path.startsWith(prefix));

    if (!isApiRoute && req.method === "GET") {
        return res.sendFile(path.join(__dirname, "../frontend/index.html"));
    }

    next();
});

app.use(notFound);
app.use(errorHandler);

async function startServer() {
    try {
        if (!process.env.JWT_SECRET?.trim() || process.env.JWT_SECRET === "change-this-secret") {
            throw new Error("Set JWT_SECRET to a unique secret.");
        }
        await connectDatabase();
        await provisionAdmin();
        startPhpServer();

        app.listen(PORT, "0.0.0.0", () => {
            console.log(`Server running at http://localhost:${PORT}`);
        });
    } catch (error) {
        console.error("Failed to start server:", error.message);
        process.exit(1);
    }
}

async function shutdown() {
    stopPhpServer();
    await mongoose.connection.close();

    process.exit(0);
}

process.on("SIGINT", shutdown);
process.on("SIGTERM", shutdown);

startServer();
