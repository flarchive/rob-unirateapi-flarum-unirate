// Hand-written (no build step, no npm dependencies). Flarum 2 admin settings.
(function () {
  'use strict';
  var app = flarum.reg.get('core', 'admin/app');
  app = app && app.default ? app.default : app;
  var Extend = flarum.reg.get('core', 'common/extenders');
  Extend = Extend && Extend.default ? Extend.default : Extend;
  var t = function (key) {
    return app.translator.trans('unirate-currency.admin.settings.' + key);
  };

  module.exports = {
    extend: [
      new Extend.Admin()
        .setting(function () {
          return { setting: 'unirate-currency.api_key', type: 'text', label: t('api_key_label'), help: t('api_key_help') };
        })
        .setting(function () {
          return { setting: 'unirate-currency.cache_minutes', type: 'number', min: 1, label: t('cache_minutes_label'), help: t('cache_minutes_help') };
        }),
    ],
  };
})();
