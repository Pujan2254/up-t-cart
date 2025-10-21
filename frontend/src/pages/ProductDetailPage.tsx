import { useParams, useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { useCartStore } from '../store/cartStore';
import { Product } from '../types';

export default function ProductDetailPage() {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const addItem = useCartStore((state) => state.addItem);

  const { data: product, isLoading, error } = useQuery<Product>({
    queryKey: ['product', id],
    queryFn: async () => {
      const res = await fetch(`/api/products/${id}`);
      if (!res.ok) throw new Error('Failed to fetch product');
      return res.json();
    },
  });

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <div className="text-gray-600">読み込み中...</div>
      </div>
    );
  }

  if (error || !product) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <div className="text-red-600">商品が見つかりませんでした</div>
      </div>
    );
  }

  const handleAddToCart = () => {
    if (product.variants && product.variants.length > 0) {
      const variant = product.variants[0];
      addItem({
        id: variant.id,
        productId: product.id,
        title: product.title,
        variantTitle: variant.title || '',
        price: parseFloat(variant.price),
        quantity: 1,
        imageUrl: product.media_assets?.[0]?.url,
      });
      alert('カートに追加しました');
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 py-8">
      <div className="max-w-6xl mx-auto px-4">
        <button
          onClick={() => navigate(-1)}
          className="mb-6 text-indigo-600 hover:text-indigo-800"
        >
          ← 戻る
        </button>

        <div className="bg-white rounded-lg shadow-md overflow-hidden">
          <div className="grid md:grid-cols-2 gap-8 p-8">
            <div className="aspect-square bg-gray-100 rounded-lg flex items-center justify-center">
              {product.media_assets?.[0]?.url ? (
                <img
                  src={product.media_assets[0].url}
                  alt={product.title}
                  className="w-full h-full object-cover rounded-lg"
                />
              ) : (
                <div className="text-gray-400 text-6xl">📦</div>
              )}
            </div>

            <div>
              <h1 className="text-3xl font-bold text-gray-900 mb-4">
                {product.title}
              </h1>

              <div className="text-3xl font-bold text-indigo-600 mb-6">
                ¥{parseFloat(product.base_price).toLocaleString()}
                {product.compare_at_price && (
                  <span className="text-lg text-gray-400 line-through ml-2">
                    ¥{parseFloat(product.compare_at_price).toLocaleString()}
                  </span>
                )}
              </div>

              <div className="prose prose-sm mb-8">
                <p className="text-gray-700 whitespace-pre-wrap">
                  {product.description}
                </p>
              </div>

              {product.variants && product.variants.length > 0 && (
                <div className="mb-6">
                  <h3 className="font-semibold mb-2">バリエーション:</h3>
                  <div className="space-y-2">
                    {product.variants.map((variant) => (
                      <div
                        key={variant.id}
                        className="flex items-center justify-between p-3 border rounded-lg"
                      >
                        <span>{variant.title}</span>
                        <span className="font-semibold">
                          ¥{parseFloat(variant.price).toLocaleString()}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              <button
                onClick={handleAddToCart}
                className="w-full bg-indigo-600 text-white py-4 rounded-lg font-semibold hover:bg-indigo-700 transition"
              >
                カートに追加
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
