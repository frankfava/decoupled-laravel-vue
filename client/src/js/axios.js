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
        const token = getToken();
        if (token) {
            config.headers['Authorization'] = `Bearer ${token}`;
        }
        return config;
    }, (error) => {
        return Promise.reject(error);
    }
);


// Helper function to get the token from localStorage (or other secure storage)
const getToken = () => {
    return localStorage.getItem('auth_token');
};

// Helper function to set the token in localStorage (or other secure storage)
const setToken = (token) => {
    localStorage.setItem('auth_token', token);
};

const clearToken = () => {
    localStorage.removeItem('auth_token');
};

// Export the Axios instance and helpers
export { axiosInstance, setToken, getToken, clearToken };
