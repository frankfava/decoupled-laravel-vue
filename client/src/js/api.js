import router from './router';
import { axiosInstance as axios, setToken, getToken, clearToken } from './axios'

export const UserRoutes = {
    Login: async (data) => {
        let res = await axios.post('/login', data)
        setToken(res.data.token);
        return res
    },
    Show: async () => {
        return await axios.get('/user')
    },
    Logout: async () => {
        let res = await axios.delete('/logout')
        clearToken();
        return res
    },
    Register: async (data) => {
        let res = await axios.post('/register', data)
        setToken(res.data.token);
        return res
    },
}