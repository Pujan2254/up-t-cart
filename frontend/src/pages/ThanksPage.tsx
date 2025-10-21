import { useEffect } from 'react'
import { useSearchParams, Link } from 'react-router-dom'

export default function ThanksPage() {
  const [searchParams] = useSearchParams()
  const orderId = searchParams.get('order_id')
  const amount = searchParams.get('amount')
  const paymentMethod = searchParams.get('payment_method')

  useEffect(() => {
    // GA4購入イベント送信（フロント計測）
    if (window.gtag && orderId && amount) {
      window.gtag('event', 'purchase', {
        transaction_id: orderId,
        value: parseFloat(amount),
        currency: 'JPY',
        payment_method: paymentMethod,
      })
    }

    // Server-Sideイベント送信（フォールバック）
    if (orderId) {
      fetch(`${import.meta.env.VITE_API_URL}/webhooks/ss-events`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          event_name: 'purchase',
          order_id: orderId,
          client_id: getGA4ClientId(),
        }),
      }).catch(console.error)
    }
  }, [orderId, amount, paymentMethod])

  return (
    <div className="container mx-auto px-4 py-16 text-center">
      <div className="max-w-2xl mx-auto">
        <div className="text-6xl mb-6">✓</div>
        <h1 className="text-3xl font-bold mb-4">ご注文ありがとうございます！</h1>

        <p className="text-gray-600 mb-8">
          注文番号: <span className="font-mono">{orderId}</span>
        </p>

        <div className="bg-gray-50 rounded-lg p-6 mb-8">
          <p className="text-sm text-gray-600 mb-2">お支払い金額</p>
          <p className="text-3xl font-bold">¥{parseFloat(amount || '0').toLocaleString()}</p>
        </div>

        <p className="text-sm text-gray-600 mb-8">
          ご登録のメールアドレスに注文確認メールを送信しました。
          <br />
          商品は数日以内に発送いたします。
        </p>

        <Link
          to="/"
          className="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition"
        >
          ショッピングを続ける
        </Link>
      </div>
    </div>
  )
}

// Helper: GA4 Client ID取得
function getGA4ClientId(): string | undefined {
  if (window.gtag) {
    let clientId: string | undefined
    window.gtag('get', import.meta.env.VITE_GA4_MEASUREMENT_ID, 'client_id', (cid: string) => {
      clientId = cid
    })
    return clientId
  }
  return undefined
}

declare global {
  interface Window {
    gtag?: (...args: any[]) => void
  }
}
