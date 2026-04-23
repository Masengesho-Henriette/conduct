import React from "react";
import { BrowserRouter, Routes, Route } from "react-router-dom";
import {AdminDashboard} from "./components/AdminDashboard.jsx";
 
import {signup} from "./components/signup.jsx";

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
       
        <Route path="/" element={<AdminDashboard />} />
      </Routes>
    </BrowserRouter>
  );
}