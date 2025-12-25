(function () {
    const mountNodes = document.querySelectorAll('[data-rm-booking-root]');
    const data = window.RMBookingData;
    const wpElement = window.wp && window.wp.element;

    if (!mountNodes.length || !data || !wpElement) {
        return;
    }

    const { createElement: h, render, useState, useMemo, useEffect } = wpElement;

    const customizationMap = new Map();
    (data.customizations || []).forEach((item) => {
        customizationMap.set(String(item.id), item);
    });

    const normalizePackage = (pkg) => {
        const normalized = { ...pkg };
        normalized.weight_kg = parseFloat(pkg.weight_kg || pkg.weightKg || 0);
        if (!normalized.weight_kg && normalized.weight_label) {
            const match = normalized.weight_label.match(/([0-9]+(?:\.[0-9]+)?)/);
            if (match) {
                normalized.weight_kg = parseFloat(match[1]);
            }
        }
        normalized.price_total = parseFloat(pkg.price_total || pkg.priceTotal || 0);
        normalized.price_per_kg = parseFloat(pkg.price_per_kg || pkg.pricePerKg || 0);
        return normalized;
    };

    const subscriptions = (data.subscriptions || []).map((subscription) => ({
        ...subscription,
        packages: (subscription.packages || []).map(normalizePackage),
    }));

    const packageMap = new Map();
    subscriptions.forEach((subscription) => {
        subscription.packages.forEach((pkg) => {
            packageMap.set(String(pkg.id), pkg);
        });
    });

    const formatCurrency = (value) =>
        new Intl.NumberFormat('en-AU', {
            style: 'currency',
            currency: 'AUD',
        }).format(value || 0);

    const defaultSubscriptionId = subscriptions.length ? String(subscriptions[0].id) : '';
    const defaultPackageId =
        subscriptions.length &&
        subscriptions[0].frequency !== 'one_off' &&
        subscriptions[0].packages.length
            ? String(subscriptions[0].packages[0].id)
            : '';

    const BookingApp = () => {
        if (!subscriptions.length) {
            return h(
                'section',
                { className: 'rm-booking rm-booking--js' },
                h(
                    'div',
                    { className: 'rm-booking__intro' },
                    h('h2', { className: 'rm-booking__title' }, 'Book A Laundry Pickup'),
                    h('p', null, 'No subscriptions are configured yet. Please contact the administrator.')
                )
            );
        }

        const [subscriptionId, setSubscriptionId] = useState(defaultSubscriptionId);
        const [packageId, setPackageId] = useState(defaultPackageId);
        const [customizations, setCustomizations] = useState([]);
        const [fields, setFields] = useState({
            street: '',
            suburb: '',
            state: 'NSW',
            country: 'Australia',
            pickup_date: '',
            pickup_time: '',
            first_name: '',
            last_name: '',
            email: '',
            phone: '',
            notes: '',
        });
        const [photo, setPhoto] = useState(null);
        const [feedback, setFeedback] = useState({ type: 'idle', message: '' });
        const [isSubmitting, setSubmitting] = useState(false);

        const selectedSubscription = useMemo(
            () => subscriptions.find((sub) => String(sub.id) === String(subscriptionId)),
            [subscriptionId]
        );

        const availablePackages = selectedSubscription?.packages || [];
        const showPackages =
            selectedSubscription &&
            selectedSubscription.frequency !== 'one_off' &&
            availablePackages.length > 0;

        useEffect(() => {
            if (!selectedSubscription || !availablePackages.length) {
                setPackageId('');
                return;
            }

            const defaultId = String(availablePackages[0].id);

            setPackageId((currentId) => {
                if (selectedSubscription.frequency === 'one_off') {
                    return defaultId;
                }

                const exists = availablePackages.some(
                    (pkg) => String(pkg.id) === String(currentId)
                );

                return exists ? currentId : defaultId;
            });
        }, [selectedSubscription]);

        const selectedPackage = useMemo(() => {
            if (!packageId) {
                return null;
            }
            return packageMap.get(String(packageId)) || null;
        }, [packageId]);

        const activePackage = useMemo(() => {
            if (showPackages) {
                return selectedPackage;
            }

            return (
                (selectedSubscription && selectedSubscription.packages[0]) ||
                selectedPackage ||
                null
            );
        }, [showPackages, selectedPackage, selectedSubscription]);

        const totals = useMemo(() => {
            const zone = 0;
            const pkg = activePackage;
            const subscriptionFrequency = selectedSubscription?.frequency || 'weekly';

            const planBillingType = pkg?.billing_type || subscriptionFrequency;
            const isRecurringPlan = planBillingType !== 'one_off';
            const weightKg = pkg && pkg.weight_kg ? pkg.weight_kg : 0;
            const effectiveWeight = weightKg > 0 ? weightKg : 1;

            let baseRecurring = 0;
            let baseOnetime = 0;

            if (pkg) {
                if (isRecurringPlan) {
                    baseRecurring = pkg.price_total || 0;
                } else {
                    baseOnetime = pkg.price_total || 0;
                }
            }

            let customRecurring = 0;
            let customOnetime = 0;

            customizations.forEach((id) => {
                const customization = customizationMap.get(String(id));
                if (!customization) {
                    return;
                }
                const price = parseFloat(customization.price || 0);
                const cost =
                    customization.unit === 'flat' ? price : price * effectiveWeight;

                if (isRecurringPlan) {
                    customRecurring += cost;
                } else {
                    customOnetime += cost;
                }
            });

            const total =
                zone + baseRecurring + baseOnetime + customRecurring + customOnetime;

            return {
                zone,
                baseRecurring,
                baseOnetime,
                customRecurring,
                customOnetime,
                total,
            };
        }, [activePackage, customizations, selectedSubscription]);

        const handleFieldChange = (event) => {
            const { name, value } = event.target;
            setFields((prev) => ({
                ...prev,
                [name]: value,
            }));
        };

        const handleCustomizationChange = (event) => {
            const { value, checked } = event.target;
            setCustomizations((prev) => {
                if (checked) {
                    return Array.from(new Set([...prev, value]));
                }
                return prev.filter((id) => id !== value);
            });
        };

        const handleSubmit = (event) => {
            event.preventDefault();
            setSubmitting(true);
            setFeedback({ type: 'idle', message: '' });

            const formData = new FormData();
            formData.append('action', 'rm_booking_submit');
            formData.append('nonce', data.nonce);
            formData.append('subscription_id', subscriptionId);
            if (packageId) {
                formData.append('package_id', packageId);
            } else if (activePackage?.id) {
                formData.append('package_id', activePackage.id);
            }

            Object.entries(fields).forEach(([key, value]) => {
                formData.append(key, value);
            });

            customizations.forEach((id) => {
                formData.append('customizations[]', id);
            });

            if (photo) {
                formData.append('photo', photo);
            }

            fetch(data.ajaxUrl, {
                method: 'POST',
                body: formData,
            })
                .then((response) => response.json())
                .then((json) => {
                    if (!json || !json.success) {
                        throw new Error((json && json.data && json.data.message) || data.strings.error);
                    }

                    setFields({
                        street: '',
                        suburb: '',
                        state: 'NSW',
                        country: 'Australia',
                        pickup_date: '',
                        pickup_time: '',
                        first_name: '',
                        last_name: '',
                        email: '',
                        phone: '',
                        notes: '',
                    });
                    setPhoto(null);
                    setCustomizations([]);
                    setFeedback({ type: 'success', message: data.strings.success });
                })
                .catch((error) => {
                    setFeedback({ type: 'error', message: error.message || data.strings.error });
                })
                .finally(() => setSubmitting(false));
        };

        const renderSubscriptionOptions = () =>
            subscriptions.map((subscription) =>
                h(
                    'label',
                    { className: 'rm-booking-card', key: subscription.id },
                    h('input', {
                        type: 'radio',
                        name: 'subscription_id',
                        value: subscription.id,
                        checked: String(subscriptionId) === String(subscription.id),
                        onChange: () => setSubscriptionId(String(subscription.id)),
                    }),
                    h(
                        'span',
                        { className: 'rm-booking-card__content' },
                        h('strong', null, subscription.title),
                        subscription.description &&
                            h('div', {
                                className: 'rm-booking-card__description',
                                dangerouslySetInnerHTML: { __html: subscription.description },
                            })
                    )
                )
            );

        const renderPackages = () => {
            if (!showPackages || !selectedSubscription) {
                return null;
            }

            return h(
                'fieldset',
                { className: 'rm-booking__fieldset rm-booking__packages is-active' },
                h(
                    'legend',
                    null,
                    selectedSubscription.frequency === 'weekly'
                        ? 'Weekly Subscription'
                        : 'Packages'
                ),
                h(
                    'div',
                    { className: 'rm-booking__options' },
                    selectedSubscription.packages.map((pkg) =>
                        h(
                            'label',
                            { className: 'rm-booking-card', key: pkg.id },
                            h('input', {
                                type: 'radio',
                                name: 'package_id',
                                value: pkg.id,
                                checked: String(packageId) === String(pkg.id),
                                onChange: () => setPackageId(String(pkg.id)),
                            }),
                            h(
                                'span',
                                { className: 'rm-booking-card__content' },
                                h(
                                    'strong',
                                    null,
                                    `${pkg.title}`
                                ),
                                pkg.description && h('span', null, pkg.description),
                                h(
                                    'span',
                                    { className: 'rm-booking-card__price' },
                                    `${formatCurrency(pkg.price_total)} ${
                                        pkg.billing_type === 'weekly' ? '/week' : '/once'
                                    }`
                                ),
                                pkg.price_per_kg
                                    ? h(
                                          'span',
                                          { className: 'rm-booking-card__note' },
                                          `$${pkg.price_per_kg.toFixed(2)} per kg`
                                      )
                                    : null
                            )
                        )
                    )
                )
            );
        };

        const renderCustomizationCards = () =>
            (data.customizations || []).map((customization) =>
                h(
                    'label',
                    { className: 'rm-booking-card rm-booking-card--checkbox', key: customization.id },
                    h('input', {
                        type: 'checkbox',
                        name: 'customizations[]',
                        value: customization.id,
                        checked: customizations.includes(String(customization.id)),
                        onChange: handleCustomizationChange,
                    }),
                    h(
                        'span',
                        { className: 'rm-booking-card__content' },
                        h('strong', null, customization.title),
                        customization.description && h('span', null, customization.description),
                        h(
                            'span',
                            { className: 'rm-booking-card__price' },
                            `$${parseFloat(customization.price || 0).toFixed(2)} ${
                                customization.unit === 'flat' ? 'flat' : 'per kg'
                            }`
                        )
                    )
                )
            );

        const planLabel = selectedSubscription?.title || 'Subscription';
        const planFrequency = selectedSubscription?.frequency || 'weekly';
        const isRecurringPlan = planFrequency !== 'one_off';

        const breakdownRows = [
            { label: 'Zone fee', value: totals.zone },
            {
                label: isRecurringPlan
                    ? `Base (${planLabel})`
                    : `Base package (${planLabel})`,
                value: isRecurringPlan ? totals.baseRecurring : totals.baseOnetime,
            },
            {
                label: `Customizations (${planLabel})`,
                value: isRecurringPlan
                    ? totals.customRecurring
                    : totals.customOnetime,
            },
        ];

        const rootClasses = ['rm-booking', 'rm-booking--js'];
        if (!showPackages) {
            rootClasses.push('rm-booking--one-off');
        }

        return h(
            'section',
            { className: rootClasses.join(' ') },
            h(
                'div',
                { className: 'rm-booking__intro' },
                h('p', { className: 'rm-booking__eyebrow' }, 'A Fresh Approach To Your Laundry'),
                h('h2', { className: 'rm-booking__title' }, 'Book A Laundry Pickup'),
                h(
                    'p',
                    { className: 'rm-booking__subtitle' },
                    'Select the subscription that fits your lifestyle, customise your order, and we will handle the rest.'
                )
            ),
            h(
                'form',
                {
                    className: 'rm-booking__form',
                    onSubmit: handleSubmit,
                    encType: 'multipart/form-data',
                },
                h('input', { type: 'hidden', name: 'action', value: 'rm_booking_submit' }),
                h('input', { type: 'hidden', name: 'nonce', value: data.nonce }),
                h(
                    'fieldset',
                    { className: 'rm-booking__fieldset' },
                    h('legend', null, 'Select Your Subscription Type'),
                    h('div', { className: 'rm-booking__options' }, renderSubscriptionOptions())
                ),
                renderPackages(),
                h(
                    'fieldset',
                    { className: 'rm-booking__fieldset' },
                    h('legend', null, 'Customization Options'),
                    h('div', { className: 'rm-booking__options rm-booking__options--grid' }, renderCustomizationCards())
                ),
                h(
                    'fieldset',
                    { className: 'rm-booking__fieldset' },
                    h('legend', null, 'Service Area'),
                    h(
                        'p',
                        { className: 'rm-booking__note' },
                        'We currently service selected Northern Beaches and Lower North Shore suburbs only.'
                    ),
                    h(
                        'div',
                        { className: 'rm-booking__grid' },
                        h(
                            'label',
                            null,
                            h('span', null, 'Street*'),
                            h('input', {
                                type: 'text',
                                name: 'street',
                                required: true,
                                value: fields.street,
                                onChange: handleFieldChange,
                            })
                        ),
                        h(
                            'label',
                            null,
                            h('span', null, 'City/Suburb*'),
                            h(
                                'select',
                                {
                                    name: 'suburb',
                                    required: true,
                                    value: fields.suburb,
                                    onChange: handleFieldChange,
                                },
                                h('option', { value: '' }, 'Choose your suburb'),
                                (data.suburbs || []).map((suburb) =>
                                    h('option', { value: suburb, key: suburb }, suburb)
                                )
                            )
                        ),
                        h(
                            'label',
                            null,
                            h('span', null, 'State*'),
                            h(
                                'select',
                                {
                                    name: 'state',
                                    required: true,
                                    value: fields.state,
                                    onChange: handleFieldChange,
                                },
                                h('option', { value: 'NSW' }, 'NSW'),
                                h('option', { value: 'ACT' }, 'ACT')
                            )
                        ),
                        h(
                            'label',
                            null,
                            h('span', null, 'Country*'),
                            h(
                                'select',
                                {
                                    name: 'country',
                                    required: true,
                                    value: fields.country,
                                    onChange: handleFieldChange,
                                },
                                h('option', { value: 'Australia' }, 'Australia')
                            )
                        )
                    )
                ),
                h(
                    'fieldset',
                    { className: 'rm-booking__fieldset' },
                    h('legend', null, 'Pickup & Delivery Schedule'),
                    h('p', { className: 'rm-booking__note' }, data.turnaround),
                    h(
                        'div',
                        { className: 'rm-booking__grid' },
                        h(
                            'label',
                            null,
                            h('span', null, 'Pickup Date*'),
                            h('input', {
                                type: 'date',
                                name: 'pickup_date',
                                required: true,
                                value: fields.pickup_date,
                                onChange: handleFieldChange,
                            })
                        ),
                        h(
                            'label',
                            null,
                            h('span', null, 'Pickup Time*'),
                            h('input', {
                                type: 'time',
                                name: 'pickup_time',
                                required: true,
                                value: fields.pickup_time,
                                onChange: handleFieldChange,
                            })
                        )
                    )
                ),
                h(
                    'fieldset',
                    { className: 'rm-booking__fieldset' },
                    h('legend', null, 'Basic Information'),
                    h(
                        'div',
                        { className: 'rm-booking__grid' },
                        [
                            { name: 'first_name', label: 'First Name*', type: 'text', required: true },
                            { name: 'last_name', label: 'Last Name*', type: 'text', required: true },
                            { name: 'email', label: 'Email*', type: 'email', required: true },
                            { name: 'phone', label: 'Phone Number', type: 'tel', required: false },
                        ].map((field) =>
                            h(
                                'label',
                                { key: field.name },
                                h('span', null, field.label),
                                h('input', {
                                    type: field.type,
                                    name: field.name,
                                    required: field.required,
                                    value: fields[field.name],
                                    onChange: handleFieldChange,
                                })
                            )
                        )
                    ),
                    h(
                        'label',
                        null,
                        h('span', null, 'Additional Notes'),
                        h('textarea', {
                            name: 'notes',
                            rows: 3,
                            placeholder: 'Leave instructions for the driver',
                            value: fields.notes,
                            onChange: handleFieldChange,
                        })
                    ),
                    h(
                        'label',
                        { className: 'rm-booking__upload' },
                        h('span', null, 'Pickup Spot Photo (optional)'),
                        h('input', {
                            type: 'file',
                            name: 'photo',
                            accept: 'image/*',
                            onChange: (event) => setPhoto(event.target.files[0] || null),
                        }),
                        h('small', null, 'Maximum file size: 5 MB')
                    )
                ),
                h(
                    'aside',
                    { className: 'rm-booking__summary' },
                    h('h3', null, 'Price Breakdown'),
                    h(
                        'ul',
                        null,
                        breakdownRows.map((row) =>
                            h(
                                'li',
                                { key: row.label },
                                h('span', null, row.label),
                                h('strong', null, formatCurrency(row.value))
                            )
                        ),
                        h(
                            'li',
                            { className: 'rm-booking__summary-total' },
                            h('span', null, 'Total (GST inclusive)'),
                            h('strong', null, formatCurrency(totals.total))
                        )
                    ),
                    h(
                        'button',
                        {
                            type: 'submit',
                            className: 'rm-booking__submit',
                            disabled: isSubmitting,
                        },
                        isSubmitting ? 'Submitting…' : 'Book a Pickup'
                    ),
                    h(
                        'p',
                        { className: 'rm-booking__help' },
                        `Need help? Contact ${data.supportEmail || 'our team'}`
                    )
                ),
                h(
                    'div',
                    {
                        className: `rm-booking__feedback${
                            feedback.type === 'success'
                                ? ' rm-booking__feedback--success'
                                : feedback.type === 'error'
                                ? ' rm-booking__feedback--error'
                                : ''
                        }`,
                        'aria-live': 'polite',
                    },
                    feedback.message
                )
            )
        );
    };

    mountNodes.forEach((node) => {
        render(h(BookingApp), node);
    });
})();
