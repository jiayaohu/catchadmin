const CART_KEY = 'mp_cart'

function getCart() {
  const list = wx.getStorageSync(CART_KEY)
  return Array.isArray(list) ? list : []
}

function saveCart(list) {
  wx.setStorageSync(CART_KEY, list || [])
  try {
    const count = (list || []).reduce((sum, item) => sum + (Number(item.qty) || 0), 0)
    if (count > 0) {
      wx.setTabBarBadge({ index: 2, text: String(count > 99 ? '99+' : count) })
    } else {
      wx.removeTabBarBadge({ index: 2 })
    }
  } catch (e) {
    // tabBar 未就绪时忽略
  }
}

function addToCart(product, qty = 1) {
  const list = getCart()
  const id = String(product.id)
  const skuId = product.sku_id != null ? String(product.sku_id) : ''
  const key = `${id}_${skuId}`
  const exist = list.find((item) => item._key === key)
  const addQty = Math.max(1, Number(qty) || 1)

  if (exist) {
    exist.qty = Number(exist.qty || 0) + addQty
  } else {
    list.push({
      _key: key,
      id: product.id,
      sku_id: product.sku_id || 0,
      name: product.name || '',
      cover: product.cover || '',
      price: Number(product.wholesale_price ?? product.price ?? 0),
      spec: product.spec || product.sku_name || '',
      stock_qty: Number(product.stock_qty || 0),
      qty: addQty,
      selected: true,
    })
  }
  saveCart(list)
  return list
}

function updateQty(key, qty) {
  const list = getCart()
  const item = list.find((i) => i._key === key)
  if (!item) return list
  const next = Math.max(0, Number(qty) || 0)
  if (next <= 0) {
    const nextList = list.filter((i) => i._key !== key)
    saveCart(nextList)
    return nextList
  }
  item.qty = next
  saveCart(list)
  return list
}

function removeItem(key) {
  const list = getCart().filter((i) => i._key !== key)
  saveCart(list)
  return list
}

function toggleSelect(key) {
  const list = getCart()
  const item = list.find((i) => i._key === key)
  if (item) {
    item.selected = !item.selected
    saveCart(list)
  }
  return list
}

function toggleSelectAll(selected) {
  const list = getCart().map((i) => ({ ...i, selected: !!selected }))
  saveCart(list)
  return list
}

function clearCart() {
  saveCart([])
  return []
}

function getSelected() {
  return getCart().filter((i) => i.selected)
}

function getTotal() {
  return getSelected().reduce((sum, i) => sum + Number(i.price) * Number(i.qty), 0)
}

function getCount() {
  return getCart().reduce((sum, i) => sum + (Number(i.qty) || 0), 0)
}

module.exports = {
  getCart,
  saveCart,
  addToCart,
  updateQty,
  removeItem,
  toggleSelect,
  toggleSelectAll,
  clearCart,
  getSelected,
  getTotal,
  getCount,
}
