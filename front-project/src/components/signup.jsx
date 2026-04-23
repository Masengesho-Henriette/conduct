import { useState } from 'react';  
import { register } from "../Api/api";

export default function Signup() {
  const [formData, setFormData] = useState({
    username: "",
    email: "",
    password: "",
    role: 'regularuser'
  });

  const handleChange = (e) => { 
        setFormData({
      ...formData,
      [e.target.name]: e.target.value
    });
  };

  const handleSignup = async (e) => {  
      e.preventDefault();  
      
        try {
      await register(formData);
      alert("Signup successful");
      setFormData({
        username: "",
        email: "",
        password: "",
        role: 'regularuser'
      });
    } catch (error) {
      console.error("Error during signup:", error);
      alert("Signup failed: " + error.message);
    }
  };

  return (
    <form onSubmit={handleSignup}>
      <input
        type="text"
        name="username"
        value={formData.username}
        placeholder="Username"
        onChange={handleChange}  
      />
      
      <input
        type="email"  
        name="email"
        value={formData.email}
        placeholder="Email"
        onChange={handleChange}  
      />
      
      <input
        type="password"  
        name="password"
        value={formData.password}
        placeholder="Password"
        onChange={handleChange}  
      />
      
      <select
        name="role"
        value={formData.role}
        onChange={handleChange}  
      >
        <option value="regularuser">Regular User</option>
        <option value="adminuser">Admin User</option>
      </select>

      <button type="submit">Register</button>  {}
    </form>
  );
}