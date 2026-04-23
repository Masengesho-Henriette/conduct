const express = require ("express");
const authRoutes=require("./routes/userRoutes");
const connectDb=require("./config/dbConnection");
const cors=require("cors");
require("dotenv").config();
const PORT=process.env.PORT;
const app=express();

app.use(express.json());
app.use(cors());

app.use('/api',authRoutes);

connectDb();

app.listen(PORT,()=>{

    console.log(`server is running on port:${PORT}`);

    
})


