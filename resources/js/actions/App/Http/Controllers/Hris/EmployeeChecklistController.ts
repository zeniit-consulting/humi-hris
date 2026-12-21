import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/checklists',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::index
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:24
* @route '/hris/checklists'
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
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeForEmployee
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:128
* @route '/hris/checklists/employees/{employee}'
*/
export const storeForEmployee = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeForEmployee.url(args, options),
    method: 'post',
})

storeForEmployee.definition = {
    methods: ["post"],
    url: '/hris/checklists/employees/{employee}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeForEmployee
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:128
* @route '/hris/checklists/employees/{employee}'
*/
storeForEmployee.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return storeForEmployee.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeForEmployee
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:128
* @route '/hris/checklists/employees/{employee}'
*/
storeForEmployee.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeForEmployee.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeForEmployee
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:128
* @route '/hris/checklists/employees/{employee}'
*/
const storeForEmployeeForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeForEmployee.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeForEmployee
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:128
* @route '/hris/checklists/employees/{employee}'
*/
storeForEmployeeForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeForEmployee.url(args, options),
    method: 'post',
})

storeForEmployee.form = storeForEmployeeForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
export const sync = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(args, options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/hris/checklists/{checklist}/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
sync.url = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return sync.definition.url
            .replace('{checklist}', parsedArgs.checklist.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
sync.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
const syncForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::sync
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:150
* @route '/hris/checklists/{checklist}/sync'
*/
syncForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(args, options),
    method: 'post',
})

sync.form = syncForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::reviewExit
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
export const reviewExit = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reviewExit.url(args, options),
    method: 'post',
})

reviewExit.definition = {
    methods: ["post"],
    url: '/hris/checklists/{checklist}/review',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::reviewExit
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
reviewExit.url = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return reviewExit.definition.url
            .replace('{checklist}', parsedArgs.checklist.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::reviewExit
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
reviewExit.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reviewExit.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::reviewExit
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
const reviewExitForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reviewExit.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::reviewExit
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:211
* @route '/hris/checklists/{checklist}/review'
*/
reviewExitForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reviewExit.url(args, options),
    method: 'post',
})

reviewExit.form = reviewExitForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignExitItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
export const assignExitItem = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: assignExitItem.url(args, options),
    method: 'patch',
})

assignExitItem.definition = {
    methods: ["patch"],
    url: '/hris/checklists/items/{item}/assignment',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignExitItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
assignExitItem.url = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { item: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { item: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            item: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return assignExitItem.definition.url
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignExitItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
assignExitItem.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: assignExitItem.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignExitItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
const assignExitItemForm = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assignExitItem.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::assignExitItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:220
* @route '/hris/checklists/items/{item}/assignment'
*/
assignExitItemForm.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assignExitItem.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

assignExitItem.form = assignExitItemForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggleItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
export const toggleItem = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggleItem.url(args, options),
    method: 'patch',
})

toggleItem.definition = {
    methods: ["patch"],
    url: '/hris/checklists/items/{item}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggleItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
toggleItem.url = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { item: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { item: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            item: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return toggleItem.definition.url
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggleItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
toggleItem.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggleItem.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggleItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
const toggleItemForm = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleItem.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::toggleItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:160
* @route '/hris/checklists/items/{item}'
*/
toggleItemForm.patch = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleItem.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

toggleItem.form = toggleItemForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
export const storeTemplateItem = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeTemplateItem.url(args, options),
    method: 'post',
})

storeTemplateItem.definition = {
    methods: ["post"],
    url: '/hris/checklists/templates/{template}/items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
storeTemplateItem.url = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { template: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: typeof args.template === 'object'
        ? args.template.id
        : args.template,
    }

    return storeTemplateItem.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
storeTemplateItem.post = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeTemplateItem.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
const storeTemplateItemForm = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeTemplateItem.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::storeTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:179
* @route '/hris/checklists/templates/{template}/items'
*/
storeTemplateItemForm.post = (args: { template: number | { id: number } } | [template: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeTemplateItem.url(args, options),
    method: 'post',
})

storeTemplateItem.form = storeTemplateItemForm

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroyTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
export const destroyTemplateItem = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyTemplateItem.url(args, options),
    method: 'delete',
})

destroyTemplateItem.definition = {
    methods: ["delete"],
    url: '/hris/checklists/templates/{template}/items/{item}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroyTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
destroyTemplateItem.url = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            template: args[0],
            item: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: typeof args.template === 'object'
        ? args.template.id
        : args.template,
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return destroyTemplateItem.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroyTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
destroyTemplateItem.delete = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyTemplateItem.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroyTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
const destroyTemplateItemForm = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyTemplateItem.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\EmployeeChecklistController::destroyTemplateItem
* @see app/Http/Controllers/Hris/EmployeeChecklistController.php:230
* @route '/hris/checklists/templates/{template}/items/{item}'
*/
destroyTemplateItemForm.delete = (args: { template: number | { id: number }, item: number | { id: number } } | [template: number | { id: number }, item: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyTemplateItem.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyTemplateItem.form = destroyTemplateItemForm

const EmployeeChecklistController = { index, storeForEmployee, sync, reviewExit, assignExitItem, toggleItem, storeTemplateItem, destroyTemplateItem }

export default EmployeeChecklistController