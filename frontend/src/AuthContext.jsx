import { createContext, useContext, useEffect, useMemo, useState } from 'react'
import { api } from './api'
import { useQueryClient } from '@tanstack/react-query'

const AuthContext = createContext(null)
const roleHome = { ADMIN: '/admin', TEACHER: '/teacher', STUDENT: '/student', GUARDIAN: '/guardian' }
export const homeForRole = (role) => roleHome[role] || '/login'

export function AuthProvider({ children }) {
  const queryClient = useQueryClient()
  const [token, setToken] = useState(() => localStorage.getItem('sgms_token'))
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(Boolean(localStorage.getItem('sgms_token')))
  const [accountNotice, setAccountNotice] = useState(null)

  async function refreshUser() {
    if (!token) { setUser(null); setLoading(false); return null }
    try {
      const { data } = await api.get('/user')
      setUser(data.user)
      setAccountNotice(null)
      return data.user
    } catch (error) {
      if (error.response?.status === 403) setAccountNotice(error.response.data)
      if (error.response?.status === 401) { localStorage.removeItem('sgms_token'); setToken(null); setUser(null) }
      return null
    } finally { setLoading(false) }
  }
  useEffect(() => { refreshUser() }, [token])
  useEffect(() => {
    const expired = () => { queryClient.clear(); setToken(null); setUser(null); setAccountNotice({ sessionExpired: true }) }
    window.addEventListener('sgms:session-expired', expired)
    return () => window.removeEventListener('sgms:session-expired', expired)
  }, [])

  async function login(credentials) {
    try {
      const { data } = await api.post('/login', credentials)
      localStorage.setItem('sgms_token', data.token)
      setToken(data.token)
      setUser(data.user)
      setAccountNotice(null)
      return data.user
    } catch (error) {
      if (error.response?.status === 403) setAccountNotice(error.response.data)
      throw error
    }
  }
  async function register(body) { return (await api.post('/register', body)).data }
  async function logout() {
    try { if (token) await api.post('/logout') } finally {
      queryClient.clear(); localStorage.removeItem('sgms_token'); setToken(null); setUser(null); setAccountNotice(null)
    }
  }
  const value = useMemo(() => ({ token, user, loading, accountNotice, login, register, logout, refreshUser, isAuthenticated: Boolean(token && user) }), [token, user, loading, accountNotice])
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
export const useAuth = () => useContext(AuthContext)
