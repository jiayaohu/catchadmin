const auth = require('../../utils/auth')
const api = require('../../services/api')
const cart = require('../../utils/cart')
const guard = require('../../utils/guard')

Page({
  data: {
    isLogin: false,
    user: {},
    phone: '',
    address: '',
    companyName: '',
    whitelistText: '',
    showContact: false,
  },

  onShow() {
    cart.saveCart(cart.getCart())
    this.refreshUser()
    this.loadCompany()
  },

  refreshUser() {
    const user = auth.getUser() || {}
    let whitelistText = ''
    if (auth.isLogin()) {
      if (guard.isWhitelisted()) {
        whitelistText = '白名单已通过'
      } else {
        whitelistText = guard.whitelistMessage()
      }
    }
    this.setData({
      isLogin: auth.isLogin(),
      user,
      whitelistText,
    })
  },

  async loadCompany() {
    const conf = await api.fetchCompanyConfig()
    this.setData({
      phone: conf.phone || conf.tel || '',
      address: conf.address || '',
      companyName: conf.company_name || '',
    })
  },

  onUserTap() {
    if (!auth.isLogin()) {
      wx.navigateTo({ url: '/pages/login/login' })
    }
  },

  goOrders(e) {
    if (!guard.ensureCanOrder('/pages/orders/orders')) return
    const status = e.currentTarget.dataset.status
    wx.navigateTo({
      url: `/pages/orders/orders?status=${status || ''}`,
    })
  },

  onTodo(e) {
    if (!guard.ensureCanOrder()) return
    wx.showToast({ title: `${e.currentTarget.dataset.title}即将开放`, icon: 'none' })
  },

  onContact() {
    this.setData({ showContact: true })
  },

  closeContact() {
    this.setData({ showContact: false })
  },

  onCopyPhone() {
    const phone = this.data.phone
    if (!phone) return
    wx.setClipboardData({
      data: String(phone),
      success: () => wx.showToast({ title: '已复制', icon: 'success' }),
    })
  },

  onCallPhone() {
    const phone = this.data.phone
    if (!phone) return
    wx.makePhoneCall({ phoneNumber: String(phone) })
  },

  onLogout() {
    wx.showModal({
      title: '提示',
      content: '确定退出登录？',
      success: async (res) => {
        if (!res.confirm) return
        try {
          await api.logout()
        } catch (e) {
          // ignore
        }
        auth.logout()
        this.refreshUser()
        wx.showToast({ title: '已退出', icon: 'success' })
      },
    })
  },
})
