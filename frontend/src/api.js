import axios from 'axios'

export const api = axios.create({ baseURL: import.meta.env.VITE_API_BASE_URL || '/api', headers: { Accept: 'application/json', 'Content-Type': 'application/json' } })
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('sgms_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})
api.interceptors.response.use((response) => response, (error) => {
  if (error.response?.status === 401 && localStorage.getItem('sgms_token')) {
    localStorage.removeItem('sgms_token')
    window.dispatchEvent(new CustomEvent('sgms:session-expired'))
  }
  return Promise.reject(error)
})

export function unwrapCollection(payload, wrapper) {
  const candidate = wrapper && payload?.[wrapper] ? payload[wrapper] : payload
  if (Array.isArray(candidate)) return { data: candidate, current_page: 1, last_page: 1, total: candidate.length, per_page: candidate.length }
  return candidate && Array.isArray(candidate.data) ? candidate : { data: [], current_page: 1, last_page: 1, total: 0, per_page: 15 }
}
export function unwrapItem(payload, ...keys) {
  for (const key of keys) if (payload?.[key] !== undefined) return payload[key]
  return payload?.data ?? payload
}
export function apiMessage(error) {
  const body = error?.response?.data
  const fieldErrors = body?.errors ? Object.values(body.errors).flat() : []
  const detailText = Object.entries(body?.errors || {}).map(([field, messages]) => `${field}: ${messages.join(', ')}`).join(' · ')
  return { status: error?.response?.status, message: [body?.message || error?.message || 'Request failed', detailText].filter(Boolean).join(' — '), fields: body?.errors || {}, details: fieldErrors }
}
export function resourceApi(path, wrapper) {
  return {
    list: async (page = 1, filters = {}) => unwrapCollection((await api.get(path, { params: { page, ...filters } })).data, wrapper),
    get: async (id) => unwrapItem((await api.get(`${path}/${id}`)).data, wrapper?.replace(/s$/, ''), 'data'),
    create: async (body) => (await api.post(path, body)).data,
    update: async (id, body) => (await api.patch(`${path}/${id}`, body)).data,
    remove: async (id) => (await api.delete(`${path}/${id}`)).data,
  }
}
