import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reimbursements',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::index
* @see app/Http/Controllers/Api/PortalReimbursementController.php:17
* @route '/api/mobile/v1/portal/reimbursements'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/reimbursements',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::store
* @see app/Http/Controllers/Api/PortalReimbursementController.php:53
* @route '/api/mobile/v1/portal/reimbursements'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
export const attachment = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachment.url(args, options),
    method: 'get',
})

attachment.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment.url = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            reimbursement: args[0],
            index: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reimbursement: typeof args.reimbursement === 'object'
        ? args.reimbursement.id
        : args.reimbursement,
        index: args.index,
    }

    return attachment.definition.url
            .replace('{reimbursement}', parsedArgs.reimbursement.toString())
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment.get = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachment.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachment.head = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: attachment.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
const attachmentForm = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachmentForm.get = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalReimbursementController::attachment
* @see app/Http/Controllers/Api/PortalReimbursementController.php:127
* @route '/api/mobile/v1/portal/reimbursements/{reimbursement}/attachments/{index}'
*/
attachmentForm.head = (args: { reimbursement: number | { id: number }, index: string | number } | [reimbursement: number | { id: number }, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachment.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

attachment.form = attachmentForm

const reimbursements = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    attachment: Object.assign(attachment, attachment),
}

export default reimbursements