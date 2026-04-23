import axios from 'axios';

const Api= axios.create({
    baseURL:"http://localhost:2000//api"
});

const signup=async (formData)=>{

    try{

    const response=await Api.post('/signup',formData);
        return res.data;
    }
    catch(error){

        return error.response|| {"message":"failed"}
        }
}



import axios from 'axios';

const Api= axios.create({
    baseURL:"http://localhost:2000//api"
});

const login=async (formData)=>{

    try{

    const response=await Api.post('/login',formData);
        return res.data;
    }
    catch(error){

        return error.response|| {"message":"failed"}
        }
}

