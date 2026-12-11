type HasOwnTarget = { hasOwn?: (object: object, key: PropertyKey) => boolean };

// Some older phone browsers lack Object.hasOwn, which the Inertia form code calls on every page.
export function installObjectHasOwn(target: HasOwnTarget = Object as HasOwnTarget): void {
    if (typeof target.hasOwn === "function") {
        return;
    }

    Object.defineProperty(target, "hasOwn", {
        value: (object: object, key: PropertyKey) =>
            Object.prototype.hasOwnProperty.call(Object(object), key),
        configurable: true,
        writable: true,
    });
}

installObjectHasOwn();
