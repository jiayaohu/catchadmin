const api = require('../../services/api')
const auth = require('../../utils/auth')

Page({
  data: {
    loading: false,
    agreed: false,
    redirect: '',
  },

  onLoad(options) {
    this.setData({
      redirect: options.redirect ? decodeURIComponent(options.redirect) : '',
    })
  },

  toggleAgree() {
    this.setData({ agreed: !this.data.agreed })
  },

  onNeedAgree() {
    wx.showToast({ title: '请先勾选协议', icon: 'none' })
  },

  onGetPhoneNumber(e) {
    if (this.data.loading) return

    if (!e.detail || e.detail.errMsg !== 'getPhoneNumber:ok') {
      wx.showToast({ title: '需要授权手机号才能登录', icon: 'none' })
      return
    }

    const phoneCode = e.detail.code || ''
    if (!phoneCode) {
      wx.showToast({ title: '获取手机号失败，请使用真机或新版基础库', icon: 'none' })
      return
    }

    this.setData({ loading: true })
    wx.showLoading({ title: '登录中...', mask: true })

    wx.login({
      success: async (loginRes) => {
        try {
          if (!loginRes.code) {
            throw new Error('获取微信 code 失败')
          }
          const data = await api.wxLogin({
            code: loginRes.code,
            js_code: phoneCode,
          })
          this.saveLogin(data)
          wx.showToast({ title: '登录成功', icon: 'success' })
          setTimeout(() => this.afterLoginJump(), 400)
        } catch (err) {
          wx.showToast({ title: (err && err.message) || '登录失败', icon: 'none' })
        } finally {
          wx.hideLoading()
          this.setData({ loading: false })
        }
      },
      fail: () => {
        wx.hideLoading()
        this.setData({ loading: false })
        wx.showToast({ title: '微信登录失败', icon: 'none' })
      },
    })
  },

  saveLogin(data) {
    const token = data.token || data.access_token || ''
    const user = data.userinfo || data.user || data
    if (!token) {
      throw new Error('登录失败：未返回 token')
    }
    auth.setToken(token)
    auth.setUser({
      id: user.id || user.uid,
      nickname: user.nickname || '微信用户',
      avatar: user.avatar || '',
      phone: user.phone || user.mobile || '',
      whitelist_status: user.whitelist_status,
      reject_reason: user.reject_reason || '',
    })
    getApp().globalData.userInfo = auth.getUser()
  },

  afterLoginJump() {
    const redirect = this.data.redirect
    if (redirect === 'tab_cart') {
      wx.switchTab({ url: '/pages/cart/cart' })
      return
    }
    if (redirect === 'tab_category') {
      wx.switchTab({ url: '/pages/category/category' })
      return
    }
    if (redirect && redirect.startsWith('/pages/')) {
      wx.redirectTo({
        url: redirect,
        fail: () => {
          wx.switchTab({ url: '/pages/index/index' })
        },
      })
      return
    }
    wx.navigateBack({
      fail: () => wx.switchTab({ url: '/pages/mine/mine' }),
    })
  },
})
