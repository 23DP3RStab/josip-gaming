import axios from 'axios';

window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

let redirectingToLogin = false;

window.axios.interceptors.response.use(
    (response) => response,
    (error) => {
        const status = error?.response?.status;
        if ((status === 401 || status === 419) && !redirectingToLogin) {
            const path = window.location.pathname;
            if (path !== '/login' && path !== '/register' && path !== '/') {
                redirectingToLogin = true;
                window.location.assign('/login');
            }
        }

        return Promise.reject(error);
    },
);
