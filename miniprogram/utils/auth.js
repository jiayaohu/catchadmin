const TOKEN_KEY = 'mp_token'
const USER_KEY = 'mp_user'

function getToken() {
  return wx.getStorageSync(TOKEN_KEY) || ''
}

function setToken(token) {
  wx.setStorageSync(TOKEN_KEY, token || '')
}

function clearToken() {
  wx.removeStorageSync(TOKEN_KEY)
}

function getUser() {
  return wx.getStorageSync(USER_KEY) || null
}

function setUser(user) {
  wx.setStorageSync(USER_KEY, user || null)
}

function clearUser() {
  wx.removeStorageSync(USER_KEY)
}

function isLogin() {
  return !!getToken()
}

function logout() {
  clearToken()
  clearUser()
}

module.exports = {
  getToken,
  setToken,
  clearToken,
  getUser,
  setUser,
  clearUser,
  isLogin,
  logout,
}
