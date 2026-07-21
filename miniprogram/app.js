const cart = require('./utils/cart')

App({
  globalData: {
    userInfo: null,
  },

  onLaunch() {
    cart.saveCart(cart.getCart())
  },
})
