const auth = require('./auth')

/** 白名单已通过 */
const WHITELIST_APPROVED = 2

function getWhitelistStatus() {
  const user = auth.getUser() || {}
  return Number(user.whitelist_status || 0)
}

function isWhitelisted() {
  return getWhitelistStatus() === WHITELIST_APPROVED
}

function whitelistMessage() {
  const status = getWhitelistStatus()
  if (status === 1) return '账号审核中，通过后方可订货'
  if (status === 3) {
    const user = auth.getUser() || {}
    const reason = user.reject_reason ? `：${user.reject_reason}` : ''
    return `账号未通过白名单审核${reason}`
  }
  return '账号未在白名单中，暂不可订货'
}

/**
 * 需要登录；未登录则跳转登录页
 * @returns {boolean}
 */
function ensureLogin(redirectUrl) {
  if (auth.isLogin()) return true
  const url = redirectUrl
    ? `/pages/login/login?redirect=${encodeURIComponent(redirectUrl)}`
    : '/pages/login/login'
  wx.navigateTo({ url })
  return false
}

/**
 * 需要登录且白名单通过
 * @returns {boolean}
 */
function ensureCanOrder(redirectUrl) {
  if (!ensureLogin(redirectUrl)) return false
  if (!isWhitelisted()) {
    wx.showModal({
      title: '无法操作',
      content: whitelistMessage(),
      showCancel: false,
      confirmText: '知道了',
    })
    return false
  }
  return true
}

/**
 * Tab 页鉴权失败时回首页
 */
function ensureCanOrderOrHome() {
  if (!auth.isLogin()) {
    wx.showToast({ title: '请先登录', icon: 'none' })
    setTimeout(() => {
      wx.navigateTo({ url: '/pages/login/login?redirect=tab_cart' })
    }, 300)
    return false
  }
  if (!isWhitelisted()) {
    wx.showModal({
      title: '无法访问',
      content: whitelistMessage(),
      showCancel: false,
      success: () => {
        wx.switchTab({ url: '/pages/index/index' })
      },
    })
    return false
  }
  return true
}

module.exports = {
  WHITELIST_APPROVED,
  getWhitelistStatus,
  isWhitelisted,
  whitelistMessage,
  ensureLogin,
  ensureCanOrder,
  ensureCanOrderOrHome,
}
