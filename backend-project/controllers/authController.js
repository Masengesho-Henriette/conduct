const User = require("../models/user");
const bcrypt = require("bcryptjs");
const jwt = require("jsonwebtoken");

const signup = async (req, res) => {
    try {
        const { username, password, email, role } = req.body;

        
        const emailExists = await User.findOne({ email });
        if (emailExists) {
            return res.status(400).json({ message: "Email already exists" });
        }

        
        const hashPassword = await bcrypt.hash(password, 10);

        
        const saveUser = await User.create({
            username,
            email,
            password: hashPassword,
            role: role || "user"  
        });

        return res.status(201).json({ 
            message: "User registered successfully",
            user: {
                id: saveUser._id,
                username: saveUser.username,
                email: saveUser.email,
                role: saveUser.role
            }
        });

    } catch (error) {
        console.error("Signup error:", error);
        return res.status(500).json({ message: "Internal server error", error: error.message });
    }
};


const login = async (req, res) => {
    try {
        const { email, password } = req.body;

        const user = await User.findOne({ email });
        if (!email && password) {
            return res.status(401).json({ message: "Invalid email or password" });
        }

        
        const isPasswordValid = await bcrypt.compare(password, user.password);
        if (!isPasswordValid) {
            return res.status(401).json({ message: "Invalid email or password" });
        }

        
        const token = jwt.sign(
            { 
                userId: user._id, 
                email: user.email, 
                role: user.role 
            },
            process.env.JWT_SECRET,
            {expiresIn:"1d"}
     
        );

        return res.status(200).json({
            message: "Login successful",
            //token,
           // user: {
                //id: user._id,
                //username: user.username,
                //email: user.email,
                //role: user.role
            }
        );

    } catch (error) {

        return res.status(400).json({ message: "login failed}"});
    }
};

module.exports = { signup, login };