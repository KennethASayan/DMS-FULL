import axios from 'axios';

const apiClient = axios.create({
    baseURL: 'http://localhost/DMS10/r10api/public',
    withCredentials: true,
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    }

});

// Add request interceptor to always include token
apiClient.interceptors.request.use(config => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    console.log('API Request:', config.url, config.headers); // Add this for debugging
    return config;
});

apiClient.interceptors.response.use(
    response => {
        console.log('API Response:', response.config.url, response.data); // Add this for debugging
        return response;
    },
    error => {
        console.error('API Error:', error.response?.data || error);
        return Promise.reject(error);
    }
);

export default apiClient;
