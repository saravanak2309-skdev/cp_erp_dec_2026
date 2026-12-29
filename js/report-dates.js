// firstDay: the earliest date this user may see, DD-MM-YYYY. Leave out for no limit.
function validReportRange(from, to, firstDay) {
    function parse(value) {
        const match = /^(\d{1,2})-(\d{1,2})-(\d{4})$/.exec(value);
        if (!match) return null;
        const day = Number(match[1]), month = Number(match[2]), year = Number(match[3]);
        const date = new Date(year, month - 1, day);
        return date.getFullYear() === year && date.getMonth() === month - 1 &&
            date.getDate() === day ? date : null;
    }
    const start = parse(from), end = parse(to);
    if (!start || !end) {
        toastr.error("Enter both dates in DD-MM-YYYY format.");
        return false;
    }
    if (start > end) {
        toastr.error("From Date cannot be after To Date.");
        return false;
    }
    if (firstDay && start < parse(firstDay)) {
        toastr.error("You can view only the last 3 days. Choose a From Date of " + firstDay + " or later.");
        return false;
    }
    return true;
}
