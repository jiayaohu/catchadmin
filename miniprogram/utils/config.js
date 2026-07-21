/**
 * 小程序环境配置
 * 本地开发：后端 CatchAdmin 默认 http://127.0.0.1:8080
 * 正式环境请改为 HTTPS 域名，并在微信公众平台配置 request 合法域名
 */
const ENV = 'dev'

const HOSTS = {
  // 真机调试请改为电脑局域网 IP，如 http://192.168.1.10:8080
  dev: 'http://127.0.0.1:8080',
  prod: 'https://your-domain.com',
}

const BASE_HOST = HOSTS[ENV] || HOSTS.dev

module.exports = {
  ENV,
  BASE_HOST,
  /** 接口前缀 */
  BASE_URL: `${BASE_HOST}/api`,
  /**
   * 小程序业务接口前缀（走 app/ 层）
   * 对应后端 routes/mp.php → /api/mp/*
   */
  MP_PREFIX: '/mp',
}
