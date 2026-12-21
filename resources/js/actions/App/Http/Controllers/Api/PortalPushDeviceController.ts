import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/api/mobile/v1/portal/push-devices'
*/
const storebc993095cfb92293c341bdd8dd907bf1 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storebc993095cfb92293c341bdd8dd907bf1.url(options),
    method: 'post',
})

storebc993095cfb92293c341bdd8dd907bf1.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/push-devices',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/api/mobile/v1/portal/push-devices'
*/
storebc993095cfb92293c341bdd8dd907bf1.url = (options?: RouteQueryOptions) => {
    return storebc993095cfb92293c341bdd8dd907bf1.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/api/mobile/v1/portal/push-devices'
*/
storebc993095cfb92293c341bdd8dd907bf1.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storebc993095cfb92293c341bdd8dd907bf1.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/api/mobile/v1/portal/push-devices'
*/
const storebc993095cfb92293c341bdd8dd907bf1Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storebc993095cfb92293c341bdd8dd907bf1.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/api/mobile/v1/portal/push-devices'
*/
storebc993095cfb92293c341bdd8dd907bf1Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storebc993095cfb92293c341bdd8dd907bf1.url(options),
    method: 'post',
})

storebc993095cfb92293c341bdd8dd907bf1.form = storebc993095cfb92293c341bdd8dd907bf1Form
/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/portal/api/push-devices'
*/
const store8b696143555d046927cc9ef0f8603c84 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store8b696143555d046927cc9ef0f8603c84.url(options),
    method: 'post',
})

store8b696143555d046927cc9ef0f8603c84.definition = {
    methods: ["post"],
    url: '/portal/api/push-devices',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/portal/api/push-devices'
*/
store8b696143555d046927cc9ef0f8603c84.url = (options?: RouteQueryOptions) => {
    return store8b696143555d046927cc9ef0f8603c84.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/portal/api/push-devices'
*/
store8b696143555d046927cc9ef0f8603c84.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store8b696143555d046927cc9ef0f8603c84.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/portal/api/push-devices'
*/
const store8b696143555d046927cc9ef0f8603c84Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store8b696143555d046927cc9ef0f8603c84.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::store
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:65
* @route '/portal/api/push-devices'
*/
store8b696143555d046927cc9ef0f8603c84Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store8b696143555d046927cc9ef0f8603c84.url(options),
    method: 'post',
})

store8b696143555d046927cc9ef0f8603c84.form = store8b696143555d046927cc9ef0f8603c84Form

export const store = {
    '/api/mobile/v1/portal/push-devices': storebc993095cfb92293c341bdd8dd907bf1,
    '/portal/api/push-devices': store8b696143555d046927cc9ef0f8603c84,
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/api/mobile/v1/portal/push-devices'
*/
const destroybc993095cfb92293c341bdd8dd907bf1 = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroybc993095cfb92293c341bdd8dd907bf1.url(options),
    method: 'delete',
})

destroybc993095cfb92293c341bdd8dd907bf1.definition = {
    methods: ["delete"],
    url: '/api/mobile/v1/portal/push-devices',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/api/mobile/v1/portal/push-devices'
*/
destroybc993095cfb92293c341bdd8dd907bf1.url = (options?: RouteQueryOptions) => {
    return destroybc993095cfb92293c341bdd8dd907bf1.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/api/mobile/v1/portal/push-devices'
*/
destroybc993095cfb92293c341bdd8dd907bf1.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroybc993095cfb92293c341bdd8dd907bf1.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/api/mobile/v1/portal/push-devices'
*/
const destroybc993095cfb92293c341bdd8dd907bf1Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroybc993095cfb92293c341bdd8dd907bf1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/api/mobile/v1/portal/push-devices'
*/
destroybc993095cfb92293c341bdd8dd907bf1Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroybc993095cfb92293c341bdd8dd907bf1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroybc993095cfb92293c341bdd8dd907bf1.form = destroybc993095cfb92293c341bdd8dd907bf1Form
/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/portal/api/push-devices'
*/
const destroy8b696143555d046927cc9ef0f8603c84 = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy8b696143555d046927cc9ef0f8603c84.url(options),
    method: 'delete',
})

destroy8b696143555d046927cc9ef0f8603c84.definition = {
    methods: ["delete"],
    url: '/portal/api/push-devices',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/portal/api/push-devices'
*/
destroy8b696143555d046927cc9ef0f8603c84.url = (options?: RouteQueryOptions) => {
    return destroy8b696143555d046927cc9ef0f8603c84.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/portal/api/push-devices'
*/
destroy8b696143555d046927cc9ef0f8603c84.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy8b696143555d046927cc9ef0f8603c84.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/portal/api/push-devices'
*/
const destroy8b696143555d046927cc9ef0f8603c84Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy8b696143555d046927cc9ef0f8603c84.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroy
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:90
* @route '/portal/api/push-devices'
*/
destroy8b696143555d046927cc9ef0f8603c84Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy8b696143555d046927cc9ef0f8603c84.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy8b696143555d046927cc9ef0f8603c84.form = destroy8b696143555d046927cc9ef0f8603c84Form

export const destroy = {
    '/api/mobile/v1/portal/push-devices': destroybc993095cfb92293c341bdd8dd907bf1,
    '/portal/api/push-devices': destroy8b696143555d046927cc9ef0f8603c84,
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::storeWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:15
* @route '/portal/api/web-push-subscriptions'
*/
export const storeWebPushSubscription = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeWebPushSubscription.url(options),
    method: 'post',
})

storeWebPushSubscription.definition = {
    methods: ["post"],
    url: '/portal/api/web-push-subscriptions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::storeWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:15
* @route '/portal/api/web-push-subscriptions'
*/
storeWebPushSubscription.url = (options?: RouteQueryOptions) => {
    return storeWebPushSubscription.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::storeWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:15
* @route '/portal/api/web-push-subscriptions'
*/
storeWebPushSubscription.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeWebPushSubscription.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::storeWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:15
* @route '/portal/api/web-push-subscriptions'
*/
const storeWebPushSubscriptionForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeWebPushSubscription.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::storeWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:15
* @route '/portal/api/web-push-subscriptions'
*/
storeWebPushSubscriptionForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeWebPushSubscription.url(options),
    method: 'post',
})

storeWebPushSubscription.form = storeWebPushSubscriptionForm

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroyWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:49
* @route '/portal/api/web-push-subscriptions'
*/
export const destroyWebPushSubscription = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyWebPushSubscription.url(options),
    method: 'delete',
})

destroyWebPushSubscription.definition = {
    methods: ["delete"],
    url: '/portal/api/web-push-subscriptions',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroyWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:49
* @route '/portal/api/web-push-subscriptions'
*/
destroyWebPushSubscription.url = (options?: RouteQueryOptions) => {
    return destroyWebPushSubscription.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroyWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:49
* @route '/portal/api/web-push-subscriptions'
*/
destroyWebPushSubscription.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyWebPushSubscription.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroyWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:49
* @route '/portal/api/web-push-subscriptions'
*/
const destroyWebPushSubscriptionForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyWebPushSubscription.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPushDeviceController::destroyWebPushSubscription
* @see app/Http/Controllers/Api/PortalPushDeviceController.php:49
* @route '/portal/api/web-push-subscriptions'
*/
destroyWebPushSubscriptionForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyWebPushSubscription.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyWebPushSubscription.form = destroyWebPushSubscriptionForm

const PortalPushDeviceController = { store, destroy, storeWebPushSubscription, destroyWebPushSubscription }

export default PortalPushDeviceController