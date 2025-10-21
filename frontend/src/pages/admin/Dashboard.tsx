import { Link } from 'react-router-dom';

export default function AdminDashboard() {
  return (
    <div className="min-h-screen bg-gray-50">
      <nav className="bg-white shadow-sm border-b">
        <div className="max-w-7xl mx-auto px-4 py-4">
          <div className="flex items-center justify-between">
            <h1 className="text-2xl font-bold text-gray-900">
              UP-T Cart 管理画面
            </h1>
            <Link
              to="/"
              className="text-indigo-600 hover:text-indigo-800 font-semibold"
            >
              ストアに戻る
            </Link>
          </div>
        </div>
      </nav>

      <div className="max-w-7xl mx-auto px-4 py-8">
        <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div className="bg-white rounded-lg shadow-md p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-gray-900">商品管理</h2>
              <div className="text-3xl">📦</div>
            </div>
            <p className="text-gray-600 text-sm mb-4">
              商品の追加、編集、削除を行います
            </p>
            <button className="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
              商品を管理
            </button>
          </div>

          <div className="bg-white rounded-lg shadow-md p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-gray-900">注文管理</h2>
              <div className="text-3xl">📋</div>
            </div>
            <p className="text-gray-600 text-sm mb-4">
              注文の確認、ステータス更新を行います
            </p>
            <button className="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
              注文を管理
            </button>
          </div>

          <div className="bg-white rounded-lg shadow-md p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-gray-900">在庫管理</h2>
              <div className="text-3xl">📊</div>
            </div>
            <p className="text-gray-600 text-sm mb-4">
              在庫数の確認、調整を行います
            </p>
            <button className="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
              在庫を管理
            </button>
          </div>

          <div className="bg-white rounded-lg shadow-md p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-gray-900">
                クーポン管理
              </h2>
              <div className="text-3xl">🎫</div>
            </div>
            <p className="text-gray-600 text-sm mb-4">
              クーポンの作成、管理を行います
            </p>
            <button className="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
              クーポンを管理
            </button>
          </div>

          <div className="bg-white rounded-lg shadow-md p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-gray-900">レポート</h2>
              <div className="text-3xl">📈</div>
            </div>
            <p className="text-gray-600 text-sm mb-4">
              売上、KPIレポートを確認します
            </p>
            <button className="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
              レポートを見る
            </button>
          </div>

          <div className="bg-white rounded-lg shadow-md p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-gray-900">設定</h2>
              <div className="text-3xl">⚙️</div>
            </div>
            <p className="text-gray-600 text-sm mb-4">
              ストア、支払い、配送の設定を行います
            </p>
            <button className="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition">
              設定を変更
            </button>
          </div>
        </div>

        <div className="mt-8 bg-white rounded-lg shadow-md p-6">
          <h2 className="text-xl font-semibold text-gray-900 mb-4">
            最近の注文
          </h2>
          <div className="text-center text-gray-500 py-8">
            注文データを読み込み中...
          </div>
        </div>
      </div>
    </div>
  );
}
