# ExternalStorage sample

This sample stores large payloads in S3 and keeps only small references in the workflow history.

The workflow receives a batch ID and an order count. The `FetchOrders` activity returns about 300 KB of orders,
and the `ProcessOrders` activity returns a short summary. The orders are larger than the 256 KiB threshold,
so the RoadRunner worker stores them in S3. The workflow input and the summary stay inline.

The client and the worker must use the same bucket:

- the client uses `ClientOptions::withExternalStorage()` with `S3StorageDriver`, see [ExecuteCommand](./ExecuteCommand.php);
- the worker runs in RoadRunner 3.3 or later with the `temporal.external_storage` section, see [.rr.yaml](./.rr.yaml).

## Run the sample

1. Start an S3-compatible server and create the `temporal-payloads` bucket.
   For a local run, use S3Mock:

   ```bash
   docker run -d -p 9090:9090 adobe/s3mock:5.2.3
   curl -X PUT http://localhost:9090/temporal-payloads
   ```

2. Set the S3 environment for the worker and the client.
   For AWS S3, leave `S3_ENDPOINT` unset and set your bucket and credentials.

   ```bash
   export S3_ENDPOINT=http://localhost:9090
   export S3_BUCKET=temporal-payloads
   export AWS_REGION=us-east-1
   export AWS_ACCESS_KEY_ID=test
   export AWS_SECRET_ACCESS_KEY=test
   ```

3. From the `app` directory, start the worker of this sample:

   ```bash
   ./rr serve -c src/ExternalStorage/.rr.yaml
   ```

4. From the root of the project, run the sample:

   ```bash
   php ./app/app.php external-storage
   ```

Expected output:

```
Starting OrderWorkflow for batch BATCH-20261202-152832 with 1000 orders...
Started: WorkflowID=70d2dcea-97f1-4723-adea-7f528fbd8485
Result:
Batch BATCH-20261202-152832: 1000 orders processed, total weight 12503.0 kg
Activity results in the workflow history:
	ExternalStorage.FetchOrders: 487 bytes, a reference to S3
	ExternalStorage.ProcessOrders: 103 bytes, inline
```
