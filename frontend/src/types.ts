export interface Merchant {
  id: string
  name: string
  slug: string
  email: string
  status: 'active' | 'inactive' | 'suspended'
  settings: Record<string, any>
  created_at: string
  updated_at: string
}

export interface Product {
  id: string
  merchant_id: string
  title: string
  description: string | null
  base_price: string
  compare_at_price: string | null
  tax_class: 'standard' | 'reduced' | 'exempt'
  status: 'draft' | 'published' | 'archived'
  metadata: Record<string, any> | null
  published_at: string | null
  created_at: string
  updated_at: string
  variants?: Variant[]
  media_assets?: MediaAsset[]
  merchant?: Merchant
}

export interface Variant {
  id: string
  product_id: string
  sku: string
  barcode: string | null
  title: string | null
  price: string
  compare_at_price: string | null
  cost_per_item: string | null
  weight_grams: string | null
  options: Record<string, any> | null
  position: number
  created_at: string
  updated_at: string
  inventory_items?: InventoryItem[]
}

export interface InventoryItem {
  id: string
  variant_id: string
  location_id: string
  quantity: number
  reserved_quantity: number
  allow_backorder: boolean
  created_at: string
  updated_at: string
}

export interface MediaAsset {
  id: string
  url: string
  alt_text: string | null
  position: number
}

export interface CartItem {
  id: string
  productId: string
  title: string
  variantTitle: string
  price: number
  quantity: number
  imageUrl?: string
}

export interface PaginatedResponse<T> {
  data: T[]
  total: number
  per_page: number
  current_page: number
  last_page: number
}
