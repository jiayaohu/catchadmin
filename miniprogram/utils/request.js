const { BASE_URL } = require('./config')
const { getToken } = require('./auth')

function request(options = {}) {
  const {
    url,
    method = 'GET',
    data = {},
    header = {},
    needAuth = false,
    showError = true,
  } = options

  const token = getToken()
  const headers = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    ...header,
  }
  if (needAuth && token) {
    headers.Authorization = `Bearer ${token}`
  }

  return new Promise((resolve, reject) => {
    wx.request({
      url: url.startsWith('http') ? url : `${BASE_URL}${url}`,
      method,
      data,
      header: headers,
      success(res) {
        const { statusCode, data: body } = res
        if (statusCode >= 200 && statusCode < 300) {
          // CatchAdmin 常见：{ code, message, data } 或直接 data
          if (body && typeof body === 'object' && 'code' in body) {
            if (body.code === 10000 || body.code === 0 || body.code === 200) {
              resolve(body.data !== undefined ? body.data : body)
              return
            }
            if (showError) {
              wx.showToast({ title: body.message || '请求失败', icon: 'none' })
            }
            reject(Object.assign(new Error(body.message || '请求失败'), body))
            return
          }
          resolve(body)
          return
        }
        if (statusCode === 401) {
          if (showError) {
            wx.showToast({ title: '请先登录', icon: 'none' })
          }
          reject(Object.assign(new Error('请先登录'), res))
          return
        }
        if (showError) {
          const msg = (body && body.message) || `网络错误(${statusCode})`
          wx.showToast({ title: msg, icon: 'none' })
        }
        reject(Object.assign(new Error((body && body.message) || `网络错误(${statusCode})`), res))
      },
      fail(err) {
        if (showError) {
          wx.showToast({ title: '无法连接服务器', icon: 'none' })
        }
        reject(err)
      },
    })
  })
}

function get(url, data, options = {}) {
  return request({ url, method: 'GET', data, ...options })
}

function post(url, data, options = {}) {
  return request({ url, method: 'POST', data, ...options })
}

function put(url, data, options = {}) {
  return request({ url, method: 'PUT', data, ...options })
}

module.exports = {
  request,
  get,
  post,
  put,
}
