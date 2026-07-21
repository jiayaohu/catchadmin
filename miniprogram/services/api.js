const { get, post } = require('../utils/request')
const { MP_PREFIX } = require('../utils/config')

const P = MP_PREFIX

function unwrapList(res) {
  if (Array.isArray(res)) return res
  if (res && Array.isArray(res.data)) return res.data
  if (res && Array.isArray(res.list)) return res.list
  return []
}

/** 公司配置（管理台存储） */
function fetchCompanyConfig() {
  return get(`${P}/company`, {}, { showError: false }).catch(() => ({}))
}

/** 分类列表 */
function fetchCategories() {
  return get(`${P}/categories`).then((res) => unwrapList(res))
}

/**
 * 商品列表（已上架 + 真实库存）
 */
function fetchProducts(params = {}) {
  const query = {
    sort: params.sort || 'all',
    page: params.page || 1,
    limit: params.limit || 50,
  }
  if (params.category_id) query.category_id = params.category_id
  if (params.keyword) query.keyword = params.keyword

  return get(`${P}/products`, query).then((res) => {
    const list = unwrapList(res)
    return list.map(normalizeProduct)
  })
}

/** 商品详情 */
function fetchProductDetail(id) {
  return get(`${P}/products/${id}`).then(normalizeProduct)
}

function normalizeProduct(item) {
  if (!item || typeof item !== 'object') return item
  return {
    ...item,
    id: Number(item.id) || 0,
    category_id: Number(item.category_id) || 0,
    wholesale_price: Number(item.wholesale_price) || 0,
    stock_qty: Number(item.stock_qty) || 0,
    cover: item.cover || '',
    name: item.name || '',
    skus: Array.isArray(item.skus) ? item.skus : [],
  }
}

/**
 * 微信登录（对齐家和集）
 * @param {{ code: string, js_code: string, nickname?: string, avatar?: string }} payload
 * - code: wx.login 返回
 * - js_code: getPhoneNumber 返回的手机号 code
 */
function wxLogin(payload = {}) {
  return post(`${P}/wxlogin`, {
    code: payload.code || '',
    js_code: payload.js_code || '',
    nickname: payload.nickname || '',
    avatar: payload.avatar || '',
  })
}

function fetchProfile() {
  return get(`${P}/profile`, {}, { needAuth: true })
}

function logout() {
  return post(`${P}/logout`, {}, { needAuth: true, showError: false })
}

module.exports = {
  fetchCompanyConfig,
  fetchCategories,
  fetchProducts,
  fetchProductDetail,
  wxLogin,
  fetchProfile,
  logout,
}
