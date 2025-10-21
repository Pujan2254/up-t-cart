import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import apiClient from '../lib/api'
import { Product, PaginatedResponse } from '../types'

export default function ProductListPage() {
  const [searchParams] = useSearchParams()
  const merchantId = searchParams.get('merchant_id')

  const { data, isLoading, error } = useQuery({
    queryKey: ['products', merchantId],
    queryFn: async () => {
      const params = new URLSearchParams()
      if (merchantId) params.set('filter[merchant_id]', merchantId)
      params.set('filter[status]', 'published')

      const response = await apiClient.get<PaginatedResponse<Product>>(`/products?${params}`)
      return response.data
    },
  })

  if (isLoading) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="text-gray-600 text-lg">読み込み中...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="text-red-600 text-lg">エラーが発生しました</div>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <div className="container mx-auto px-4 py-8">
        <div className="mb-8">
          <h1 className="text-4xl font-bold text-gray-900 mb-2">
            令和の虎認定商品
          </h1>
          <p className="text-gray-600">
            虎たちが厳選した商品をお届けします
          </p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
          {data?.data?.map((product) => (
            <Link
              key={product.id}
              to={`/products/${product.id}`}
              className="bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1"
            >
              <div className="aspect-square bg-gray-100 flex items-center justify-center overflow-hidden">
                {product.media_assets?.[0] ? (
                  <img
                    src={product.media_assets[0].url}
                    alt={product.media_assets[0].alt_text || product.title}
                    className="w-full h-full object-cover"
                  />
                ) : (
                  <div className="text-gray-400 text-6xl">📦</div>
                )}
              </div>

              <div className="p-4">
                <h2 className="font-bold text-lg mb-2 text-gray-900 line-clamp-2">
                  {product.title}
                </h2>
                {product.description && (
                  <p className="text-gray-600 text-sm line-clamp-2 mb-4">
                    {product.description}
                  </p>
                )}

                <div className="flex items-baseline gap-2">
                  <span className="text-2xl font-bold text-indigo-600">
                    ¥{parseFloat(product.base_price).toLocaleString()}
                  </span>
                  {product.compare_at_price && (
                    <span className="text-sm text-gray-400 line-through">
                      ¥{parseFloat(product.compare_at_price).toLocaleString()}
                    </span>
                  )}
                </div>
              </div>
            </Link>
          ))}
        </div>

        {(!data?.data || data.data.length === 0) && (
          <div className="text-center py-16">
            <div className="text-gray-400 text-6xl mb-4">🛍️</div>
            <p className="text-gray-600 text-lg">商品が見つかりませんでした</p>
          </div>
        )}
      </div>
    </div>
  )
}
