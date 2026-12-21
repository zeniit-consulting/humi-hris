import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
export const save = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/portal/exit-checklist/{checklist}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
save.url = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { checklist: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { checklist: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            checklist: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        checklist: typeof args.checklist === 'object'
        ? args.checklist.id
        : args.checklist,
    }

    return save.definition.url
            .replace('{checklist}', parsedArgs.checklist.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
save.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
const saveForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
saveForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

save.form = saveForm

const exitChecklist = {
    save: Object.assign(save, save),
}

export default exitChecklist