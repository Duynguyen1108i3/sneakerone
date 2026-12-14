const mongoose = require("mongoose");

const contactMessageSchema = new mongoose.Schema(
    {
        firstName: { type: String, trim: true, maxlength: 100 },
        lastName: { type: String, trim: true, maxlength: 100 },
        email: { type: String, required: true, trim: true, maxlength: 190 },
        subject: { type: String, trim: true, maxlength: 255 },
        message: { type: String, required: true, trim: true, maxlength: 16000 }
    },
    { timestamps: true }
);

module.exports = mongoose.model("ContactMessage", contactMessageSchema);
