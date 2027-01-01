# Active member regression test

Use two separate frontend sessions A and B and a guest browser. A opted in before upgrade. B has never saved preferences.

1. Upgrade from Beta 3. In Opt-in only A appears to the guest. B has an unchecked visibility box.
2. Select Opt-out. Both appear. B has a checked box. Test an avatar and initial at 320 and 1440 px.
3. Have B uncheck the box and save. Reload as guest. Only A appears.
4. Select Disabled. Verify the list and visibility checkbox are gone.
5. Return to Opt-out. Only A appears. Have B opt in and switch back to Opt-in. Both appear.
