const api = require('../../services/api')
const cart = require('../../utils/cart')
const guard = require('../../utils/guard')
const auth = require('../../utils/auth')

Page({
  data: {
    id: 0,
    product: null,
    skus: [],
    selectedSkuId: 0,
    qty: 1,
  },

  onLoad(options) {
    const id = Number(options.id || 0)
    this.setData({ id })
  },

  onShow() {
    const id = this.data.id
    if (!id) return
    const redirect = `/pages/product/detail?id=${id}`
    if (!auth.isLogin()) {
      wx.navigateTo({ url: `/pages/login/login?redirect=${encodeURIComponent(redirect)}` })
      return
    }
    if (!guard.isWhitelisted()) {
      wx.showModal({
        title: '无法查看',
        content: guard.whitelistMessage(),
        showCancel: false,
        success: () => {
          wx.navigateBack({ fail: () => wx.switchTab({ url: '/pages/index/index' }) })
        },
      })
      return
    }
    if (!this.data.product) {
      this.loadDetail(id)
    }
  },

  async loadDetail(id) {
    wx.showLoading({ title: '加载中' })
    try {
      const product = await api.fetchProductDetail(id)
      const skus = product.skus || []
      const firstAvail = skus.find((s) => Number(s.stock_qty) > 0) || skus[0]
      this.setData({
        product,
        skus,
        selectedSkuId: firstAvail ? Number(firstAvail.id) : 0,
        qty: 1,
      })
      wx.setNavigationBarTitle({ title: product.name || '商品详情' })
    } catch (e) {
      wx.showToast({ title: (e && e.message) || '加载失败', icon: 'none' })
    } finally {
      wx.hideLoading()
    }
  },

  onSelectSku(e) {
    const id = Number(e.currentTarget.dataset.id)
    const sku = this.data.skus.find((s) => Number(s.id) === id)
    if (!sku || Number(sku.stock_qty) <= 0) {
      wx.showToast({ title: '该规格暂无库存', icon: 'none' })
      return
    }
    this.setData({ selectedSkuId: id, qty: 1 })
  },

  onMinus() {
    if (this.data.qty <= 1) return
    this.setData({ qty: this.data.qty - 1 })
  },

  onPlus() {
    const sku = this.currentSku()
    const max = sku ? Number(sku.stock_qty) : Number(this.data.product.stock_qty || 0)
    if (this.data.qty >= max) {
      wx.showToast({ title: '超过库存', icon: 'none' })
      return
    }
    this.setData({ qty: this.data.qty + 1 })
  },

  currentSku() {
    return this.data.skus.find((s) => Number(s.id) === Number(this.data.selectedSkuId))
  },

  onAddCart() {
    if (!guard.ensureCanOrder(`/pages/product/detail?id=${this.data.id}`)) return
    const product = this.data.product
    const sku = this.currentSku()
    if (!sku) {
      wx.showToast({ title: '请选择规格', icon: 'none' })
      return
    }
    if (Number(sku.stock_qty) <= 0) {
      wx.showToast({ title: '库存不足', icon: 'none' })
      return
    }
    const qty = Math.min(this.data.qty, Number(sku.stock_qty))
    cart.addToCart(
      {
        id: product.id,
        sku_id: sku.id,
        name: product.name,
        cover: product.cover,
        wholesale_price: product.wholesale_price,
        spec: sku.spec || '',
        stock_qty: sku.stock_qty,
      },
      qty
    )
    wx.showToast({ title: '已加入购物车', icon: 'success' })
  },

  goCart() {
    if (!guard.ensureCanOrder()) return
    wx.switchTab({ url: '/pages/cart/cart' })
  },
})
