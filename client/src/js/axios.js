import axios from 'axios';

// Create an Axios instance
const axiosInstance = axios.create({
    withCredentials: true,
    baseURL: import.meta.env.VITE_API_URL,
});

axiosInstance.defaults.headers.common['Content-Type'] = 'application/json'
axiosInstance.defaults.headers.common['Accept'] = 'application/json'
axiosInstance.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Request interceptor to automatically attach the token to every request
axiosInstance.interceptors.request.use(
    (config) => {
        const { token, token_is_encrypted } = getToken();
        if (token) {
            config.headers['Authorization'] = `Bearer ${token}`;
            if (token_is_encrypted) {
                config.headers['TOKEN-ENCRYPTED'] = true;
            }
        }
        return config;
    }, (error) => {
        return Promise.reject(error);
    }
);


const getToken = () => {
    return {
        token: localStorage.getItem('auth_token'),
        token_is_encrypted: !!localStorage.getItem('token_is_encrypted'),
    }
};

const setToken = (token, flag) => {
    clearToken();
    localStorage.setItem('auth_token', token);
    localStorage.setItem('token_is_encrypted', !!flag);
};

const clearToken = () => {
    localStorage.removeItem('auth_token');
    localStorage.removeItem('token_is_encrypted');
};

// Export the Axios instance and helpers
export { axiosInstance, setToken, getToken, clearToken };
