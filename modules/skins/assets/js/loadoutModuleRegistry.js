(function () {
    const modules = {}

    window.loadoutModuleRegistry = {
        register(name, handlers) {
            if (!name || typeof name !== 'string') return
            modules[name] = handlers || {}
        },
        open(name, context = {}) {
            const mod = modules[name]
            if (!mod || typeof mod.render !== 'function') {
                return false
            }
            mod.render(context)
            return true
        },
        list() {
            return Object.keys(modules)
        }
    }
})();
