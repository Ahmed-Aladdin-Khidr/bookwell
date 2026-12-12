/* WordPress translation adapter for the pinned shared contact client. */
(function () {
  const { __ } = wp.i18n;
  window.AladdinContactMessages = Object.freeze({
    validation: __( "Please add your name, email and a short message.", 'aladdin-site-tools' ),
    saving: __( "Saving your enquiry…", 'aladdin-site-tools' ),
    savedQueued: __( "Thanks—your enquiry is saved for Ahmed.", 'aladdin-site-tools' ),
    savedNotified: __( "Thanks—your enquiry is saved and Ahmed has been notified.", 'aladdin-site-tools' ),
    failure: __( "We could not confirm your enquiry. Please try again or contact Ahmed directly.", 'aladdin-site-tools' )
  });
})();
