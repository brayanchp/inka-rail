export interface DataEnvelope<T> {
  data: T
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

/** Laravel paginated resource collection. */
export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}
