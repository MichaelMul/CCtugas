import { createClient } from '@supabase/supabase-js';

const registrationForm = document.querySelector('[data-registration-form]');

if (registrationForm) {
    const password = registrationForm.querySelector('#password');
    const confirmation = registrationForm.querySelector('#password_confirmation');
    const matchMessage = registrationForm.querySelector('[data-password-match]');
    const submitButton = registrationForm.querySelector('[data-submit-button]');
    const submitLabel = registrationForm.querySelector('[data-submit-label]');
    const loadingIndicator = registrationForm.querySelector('[data-loading-indicator]');

    registrationForm.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const input = registrationForm.querySelector(`#${toggle.dataset.passwordToggle}`);
            const shouldShow = input.type === 'password';

            input.type = shouldShow ? 'text' : 'password';
            toggle.textContent = shouldShow ? 'Hide' : 'Show';
            toggle.setAttribute('aria-pressed', String(shouldShow));
            toggle.setAttribute('aria-label', `${shouldShow ? 'Hide' : 'Show'} password`);
        });
    });

    const updatePasswordMatch = () => {
        if (!confirmation.value) {
            matchMessage.hidden = true;
            confirmation.removeAttribute('aria-invalid');

            return;
        }

        const passwordsMatch = password.value === confirmation.value;
        matchMessage.hidden = false;
        matchMessage.textContent = passwordsMatch ? 'Passwords match.' : 'Passwords do not match.';
        matchMessage.classList.toggle('field-error', !passwordsMatch);
        matchMessage.classList.toggle('field-hint', passwordsMatch);
        confirmation.setAttribute('aria-invalid', String(!passwordsMatch));
    };

    password.addEventListener('input', updatePasswordMatch);
    confirmation.addEventListener('input', updatePasswordMatch);

    registrationForm.addEventListener('submit', (event) => {
        if (submitButton.disabled) {
            event.preventDefault();

            return;
        }

        submitButton.disabled = true;
        submitLabel.textContent = 'Submitting…';
        loadingIndicator.hidden = false;
    });
}

const supabaseAuthPage = document.querySelector('[data-supabase-auth-page]');

if (supabaseAuthPage) {
    initializeSupabaseAuth(supabaseAuthPage);
}

function initializeSupabaseAuth(page) {
    const authStatus = page.querySelector('[data-supabase-auth-status]');
    const signInForm = page.querySelector('[data-supabase-sign-in-form]');
    const signOutButton = page.querySelector('[data-supabase-sign-out]');
    const authError = page.querySelector('[data-supabase-auth-error]');
    const realtimeStatus = page.querySelector('[data-supabase-realtime-status]');
    const registrationList = page.querySelector('[data-supabase-registration-list]');
    const emptyMessage = page.querySelector('[data-supabase-empty]');
    const supabaseUrl = import.meta.env.VITE_SUPABASE_URL;
    const supabaseAnonKey = import.meta.env.VITE_SUPABASE_ANON_KEY;

    if (!supabaseUrl || !supabaseAnonKey) {
        authStatus.textContent = 'Supabase is not configured for this site.';
        realtimeStatus.textContent = 'Realtime updates are unavailable.';
        signInForm.querySelector('[type="submit"]').disabled = true;

        return;
    }

    const supabase = createClient(supabaseUrl, supabaseAnonKey);
    let realtimeChannel = null;

    const showAuthError = (message) => {
        authError.textContent = message;
        authError.hidden = !message;
    };

    const renderRegistrations = (registrations) => {
        registrationList.replaceChildren();
        emptyMessage.hidden = registrations.length > 0;

        registrations.forEach((registration) => {
            const item = document.createElement('li');
            const name = document.createElement('strong');
            const details = document.createElement('span');

            item.className = 'realtime-item';
            name.textContent = registration.full_name;
            details.textContent = `${registration.email} · ${registration.status} · ${registration.date_of_birth}`;
            item.append(name, details);
            registrationList.append(item);
        });
    };

    const refreshRegistrations = async () => {
        const { data, error } = await supabase
            .from('registrations')
            .select('id,full_name,email,date_of_birth,status,created_at')
            .order('created_at', { ascending: false });

        if (error) {
            realtimeStatus.textContent = `Realtime data error: ${error.message}`;
            return;
        }

        renderRegistrations(data ?? []);
        realtimeStatus.textContent = 'Realtime updates connected.';
    };

    const stopRealtime = () => {
        if (!realtimeChannel) {
            return;
        }

        supabase.removeChannel(realtimeChannel);
        realtimeChannel = null;
        realtimeStatus.textContent = 'Sign in to subscribe to realtime updates.';
        registrationList.replaceChildren();
        emptyMessage.hidden = false;
    };

    const startRealtime = () => {
        if (realtimeChannel) {
            return;
        }

        realtimeChannel = supabase
            .channel('realtime-registrations')
            .on(
                'postgres_changes',
                {
                    event: '*',
                    schema: 'public',
                    table: 'registrations',
                },
                () => refreshRegistrations(),
            )
            .subscribe((status) => {
                realtimeStatus.textContent = status === 'SUBSCRIBED'
                    ? 'Realtime updates connected.'
                    : `Realtime status: ${status}`;
            });

        refreshRegistrations();
    };

    const updateAuthUI = (session) => {
        const signedIn = Boolean(session);

        authStatus.textContent = signedIn
            ? `Signed in as ${session.user.email}`
            : 'Not signed in.';
        signInForm.hidden = signedIn;
        signOutButton.hidden = !signedIn;

        if (signedIn) {
            startRealtime();
        } else {
            stopRealtime();
        }
    };

    signInForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showAuthError('');

        const email = signInForm.querySelector('[data-supabase-email]').value;
        const password = signInForm.querySelector('[data-supabase-password]').value;
        const { error } = await supabase.auth.signInWithPassword({ email, password });

        if (error) {
            showAuthError(error.message);
        }
    });

    signOutButton.addEventListener('click', async () => {
        showAuthError('');
        const { error } = await supabase.auth.signOut();

        if (error) {
            showAuthError(error.message);
        }
    });

    supabase.auth.onAuthStateChange((_event, session) => {
        updateAuthUI(session);
    });

    supabase.auth.getSession().then(({ data }) => {
        updateAuthUI(data.session);
    });
}
