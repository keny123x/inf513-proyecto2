import axios from 'axios';

const api = axios.create({
  baseURL: `${window.location.origin}/inf513/grupo07sc/proyecto2/api/public/api`,
  headers: {
    'Accept': 'application/json',
  },
});

export default api;
