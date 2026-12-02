# CancelReason sample

This sample demonstrates how to cancel a Workflow with a reason, and how the Workflow reads that reason.

The client calls `cancel()` with a reason. The Workflow catches `CanceledFailure`, and `getOriginalMessage()` returns the reason.

From the root of the project, run the following command:

```bash
php ./app/app.php cancel-reason
```
