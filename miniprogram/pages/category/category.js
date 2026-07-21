const api = require('../../services/api')
const cart = require('../../utils/cart')
const guard = require('../../utils/guard')
const auth = require('../../utils/auth')

Page({
  data: {
    categories: [],
    products: [],
    activeId: 0,
    activeName: '',
    allowed: false,
  },

  onShow() {
    // 分类页需登录且白名单
    if (!auth.isLogin()) {
      this.setData({ allowed: false, categories: [], products: [] })
      wx.showToast({ title: '请先登录', icon: 'none' })
      setTimeout(() => {
        wx.navigateTo({ url: '/pages/login/login?redirect=tab_category' })
      }, 300)
      return
    }
    if (!guard.isWhitelisted()) {
      this.setData({ allowed: false, categories: [], products: [] })
      wx.showModal({
        title: '无法访问',
        content: guard.whitelistMessage(),
        showCancel: false,
        success: () => wx.switchTab({ url: '/pages/index/index' }),
      })
      return
    }
    this.setData({ allowed: true })
    cart.saveCart(cart.getCart())
    this.loadCategories()
  },

  async loadCategories() {
    try {
      const categories = await api.fetchCategories()
      if (!categories.length) {
        this.setData({ categories: [], products: [], activeId: 0, activeName: '' })
        return
      }
      const activeId = this.data.activeId || categories[0].id
      const current = categories.find((c) => c.id === activeId) || categories[0]
      this.setData({
        categories,
        activeId: current.id,
        activeName: current.name,
      })
      this.loadProducts(current.id)
    } catch (e) {
      this.setData({ categories: [], products: [], activeId: 0, activeName: '' })
    }
  },

  async loadProducts(categoryId) {
    try {
      const products = await api.fetchProducts({ category_id: categoryId, sort: 'all' })
      this.setData({ products: products || [] })
    } catch (e) {
      this.setData({ products: [] })
    }
  },

  onSelect(e) {
    const id = Number(e.currentTarget.dataset.id)
    const current = this.data.categories.find((c) => c.id === id)
    if (!current) return
    this.setData({ activeId: id, activeName: current.name })
    this.loadProducts(id)
  },

  goDetail(e) {
    const id = e.currentTarget.dataset.id
    if (!id) return
    wx.navigateTo({ url: `/pages/product/detail?id=${id}` })
  },
})
