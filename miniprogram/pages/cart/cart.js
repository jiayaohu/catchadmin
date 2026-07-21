const cart = require('../../utils/cart')
const auth = require('../../utils/auth')
const guard = require('../../utils/guard')

Page({
  data: {
    list: [],
    total: '0.00',
    allSelected: false,
    selectedCount: 0,
    allowed: false,
  },

  onShow() {
    if (!auth.isLogin()) {
      this.setData({ allowed: false, list: [] })
      wx.showToast({ title: '请先登录', icon: 'none' })
      setTimeout(() => {
        wx.navigateTo({ url: '/pages/login/login?redirect=tab_cart' })
      }, 300)
      return
    }
    if (!guard.isWhitelisted()) {
      this.setData({ allowed: false, list: [] })
      wx.showModal({
        title: '无法访问购物车',
        content: guard.whitelistMessage(),
        showCancel: false,
        success: () => wx.switchTab({ url: '/pages/index/index' }),
      })
      return
    }
    this.setData({ allowed: true })
    this.refresh()
  },

  refresh() {
    const list = cart.getCart()
    const selected = list.filter((i) => i.selected)
    const total = selected.reduce((sum, i) => sum + Number(i.price) * Number(i.qty), 0)
    this.setData({
      list,
      total: total.toFixed(2),
      allSelected: list.length > 0 && selected.length === list.length,
      selectedCount: selected.reduce((s, i) => s + Number(i.qty), 0),
    })
    cart.saveCart(list)
  },

  onToggle(e) {
    cart.toggleSelect(e.currentTarget.dataset.key)
    this.refresh()
  },

  onToggleAll() {
    cart.toggleSelectAll(!this.data.allSelected)
    this.refresh()
  },

  onChangeQty(e) {
    const { key, delta } = e.currentTarget.dataset
    const item = cart.getCart().find((i) => i._key === key)
    if (!item) return
    const next = Number(item.qty) + Number(delta)
    if (next > Number(item.stock_qty || 0)) {
      wx.showToast({ title: '超过库存', icon: 'none' })
      return
    }
    cart.updateQty(key, next)
    this.refresh()
  },

  onRemove(e) {
    const key = e.currentTarget.dataset.key
    wx.showModal({
      title: '提示',
      content: '确定删除该商品？',
      success: (res) => {
        if (res.confirm) {
          cart.removeItem(key)
          this.refresh()
        }
      },
    })
  },

  goHome() {
    wx.switchTab({ url: '/pages/index/index' })
  },

  onSubmit() {
    if (!guard.ensureCanOrder('tab_cart')) return
    const selected = cart.getSelected()
    if (!selected.length) {
      wx.showToast({ title: '请选择商品', icon: 'none' })
      return
    }
    wx.showToast({ title: '下单接口稍后对接', icon: 'none' })
  },
})
