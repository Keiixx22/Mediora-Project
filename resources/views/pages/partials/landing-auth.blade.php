  @guest
  <!-- Login / Register Modal -->
  <dialog id="login-modal" data-open="{{ $errors->register->any() ? 'register' : ($errors->login->any() ? 'login' : '') }}" class="auth-window" aria-labelledby="login-modal-title">
    <div class="auth-body flex flex-col gap-5">
      <div class="flex items-center justify-between">
        <h3 id="login-modal-title" data-design-text-token="headline-md" class="font-body text-headline-md text-light-on-surface">Your account</h3>
        <button type="button" id="close-login-modal" aria-label="Close login dialog" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-snow-white border border-light-outline-variant text-light-on-surface hover:bg-teal-tint">
          <svg class="icon" aria-hidden="true"><use href="#i-close"/></svg>
        </button>
      </div>

      <!-- Tabs -->
      <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-snow-white border border-light-outline-variant">
        <button type="button" data-auth-tab="login" class="py-1.5 rounded-full font-label text-label-sm transition-colors">Sign In</button>
        <button type="button" data-auth-tab="register" class="py-1.5 rounded-full font-label text-label-sm transition-colors">Register</button>
      </div>

      <!-- Sign In -->
      <form data-auth-panel="login" method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-4">
        @csrf
        <div class="flex flex-col gap-1.5">
          <label for="login-email" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Email or Phone</label>
          <input id="login-email" name="identifier" type="text" required autocomplete="username" value="{{ old('identifier') }}" placeholder="patient@example.com" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
          @error('identifier', 'login')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="login-password" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Password</label>
          <input id="login-password" name="password" type="password" required autocomplete="current-password" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
          @error('password', 'login')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <label class="inline-flex items-center gap-2 font-body text-body-sm text-light-on-surface-variant">
          <input type="checkbox" name="remember" value="1" class="rounded border-light-outline-variant text-light-primary focus:ring-light-primary"> Remember me
        </label>
        <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">
          <span data-design-text-token="label-lg">Sign In</span>
        </button>
      </form>

      <!-- Register -->
      <form data-auth-panel="register" method="POST" action="{{ route('register.submit') }}" class="hidden flex-col gap-4">
        <div id="register-alert" role="alert" class="{{ $errors->register->any() ? '' : 'hidden ' }}rounded-lg border border-red-200 bg-red-50 px-4 py-3 font-body text-body-sm text-red-700">{{ $errors->register->any() ? 'Please fix the highlighted fields.' : '' }}</div>
        @csrf
          <div class="flex flex-col gap-1.5">
            <label for="reg-name" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Full Name</label>
            <input id="reg-name" name="name" type="text" required value="{{ old('name') }}" autocomplete="name" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('name', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="reg-birth" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Date of Birth</label>
            <input id="reg-birth" name="birth_date" type="date" required value="{{ old('birth_date') }}" autocomplete="bday" max="{{ now()->subDay()->toDateString() }}" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('birth_date', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
          <div class="flex flex-col gap-1.5">
            <label for="reg-gender" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Gender</label>
            <select id="reg-gender" name="gender" required class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
              <option value="" disabled @selected(! old('gender'))>Select</option>
              <option value="male" @selected(old('gender') === 'male')>Male</option>
              <option value="female" @selected(old('gender') === 'female')>Female</option>
            </select>
            @error('gender', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="reg-address" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Address</label>
          <textarea id="reg-address" name="address" rows="2" required autocomplete="street-address" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">{{ old('address') }}</textarea>
          @error('address', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="reg-phone" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Phone Number</label>
            <input id="reg-phone" name="phone" type="tel" inputmode="tel" required value="{{ old('phone') }}" autocomplete="tel" placeholder="08123456789" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('phone', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
            <p id="reg-phone-error" class="hidden font-body text-body-sm text-red-600">Invalid phone number. Use an Indonesian number, e.g. 08123456789 or +628123456789.</p>
          </div>
          <div class="flex flex-col gap-1.5">
            <label for="reg-email" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Email</label>
            <input id="reg-email" name="email" type="email" required value="{{ old('email') }}" autocomplete="email" placeholder="patient@example.com" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('email', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="reg-password" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Password</label>
            <input id="reg-password" name="password" type="password" required autocomplete="new-password" minlength="8" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
            @error('password', 'register')<p class="font-body text-body-sm text-red-600">{{ $message }}</p>@enderror
            <p class="font-body text-body-sm text-light-on-surface-variant">Min. 8 characters, with letters and numbers.</p>
          </div>
          <div class="flex flex-col gap-1.5">
            <label for="reg-password2" data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface">Confirm Password</label>
            <input id="reg-password2" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="rounded-DEFAULT border-light-outline-variant text-body-md focus:border-light-primary focus:ring-light-primary">
          </div>
        </div>
        <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-teal-ink transition-colors duration-state-change">
          <span data-design-text-token="label-lg">Create Account</span>
        </button>
      </form>
    </div>
  </dialog>
  @endguest
