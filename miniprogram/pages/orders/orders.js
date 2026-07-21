const guard = require('../../utils/guard')
const auth = require('../../utils/auth')

Page({
  data: {
    status: '',
    tabs: [
      { label: '全部', value: '' },
      { label: '待付款', value: '1' },
      { label: '已付款', value: '2' },
      { label: '已发货', value: '3' },
      { label: '退款', value: '5' },
    ],
    allowed: false,
  },

  onLoad(options) {
    this.setData({ status: options.status != null ? String(options.status) : '' })
  },

  onShow() {
    if (!auth.isLogin()) {
      this.setData({ allowed: false })
      wx.navigateTo({
        url: `/pages/login/login?redirect=${encodeURIComponent('/pages/orders/orders')}`,
      })
      return
    }
    if (!guard.isWhitelisted()) {
      this.setData({ allowed: false })
      wx.showModal({
        title: '无法访问',
        content: guard.whitelistMessage(),
        showCancel: false,
        success: () => {
          wx.navigateBack({ fail: () => wx.switchTab({ url: '/pages/index/index' }) })
        },
      })
      return
    }
    this.setData({ allowed: true })
  },

  onTab(e) {
    this.setData({ status: String(e.currentTarget.dataset.value) })
  },
})
