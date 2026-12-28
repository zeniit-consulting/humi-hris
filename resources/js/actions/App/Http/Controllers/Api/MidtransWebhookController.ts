import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
const MidtransWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MidtransWebhookController.url(options),
    method: 'post',
})

MidtransWebhookController.definition = {
    methods: ["post"],
    url: '/api/webhooks/midtrans',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
MidtransWebhookController.url = (options?: RouteQueryOptions) => {
    return MidtransWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
MidtransWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MidtransWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
const MidtransWebhookControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MidtransWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MidtransWebhookController::__invoke
* @see app/Http/Controllers/Api/MidtransWebhookController.php:21
* @route '/api/webhooks/midtrans'
*/
MidtransWebhookControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MidtransWebhookController.url(options),
    method: 'post',
})

MidtransWebhookController.form = MidtransWebhookControllerForm

export default MidtransWebhookController