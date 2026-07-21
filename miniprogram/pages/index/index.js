const api = require('../../services/api')
const cart = require('../../utils/cart')

Page({
  data: {
    keyword: '',
    categories: [],
    products: [],
    activeCategoryId: 0,
    sort: 'all',
    filters: [
      { key: 'all', label: '全部' },
      { key: 'new', label: '新品' },
      { key: 'sales', label: '销量' },
    ],
  },

  onShow() {
    cart.saveCart(cart.getCart())
    this.loadData()
  },

  async loadData() {
    wx.showNavigationBarLoading()
    try {
      const categories = await api.fetchCategories()
      this.setData({ categories: categories || [] })
      await this.loadProducts()
    } catch (e) {
      this.setData({ categories: [], products: [] })
    } finally {
      wx.hideNavigationBarLoading()
    }
  },

  async loadProducts() {
    const { activeCategoryId, sort, keyword } = this.data
    try {
      const products = await api.fetchProducts({
        category_id: activeCategoryId || undefined,
        sort,
        keyword: keyword.trim() || undefined,
      })
      this.setData({ products: products || [] })
    } catch (e) {
      this.setData({ products: [] })
    }
  },

  onSelectCategory(e) {
    const id = Number(e.currentTarget.dataset.id || 0)
    this.setData({ activeCategoryId: id }, () => this.loadProducts())
  },

  onChangeSort(e) {
    const key = e.currentTarget.dataset.key
    if (key === this.data.sort) return
    this.setData({ sort: key }, () => this.loadProducts())
  },

  onKeywordInput(e) {
    this.setData({ keyword: e.detail.value })
  },

  onSearch() {
    this.loadProducts()
  },

  /** 首页不直接加购，进入详情选 SKU（详情页会校验登录+白名单） */
  goDetail(e) {
    const id = e.currentTarget.dataset.id
    if (!id) return
    wx.navigateTo({ url: `/pages/product/detail?id=${id}` })
  },
})
