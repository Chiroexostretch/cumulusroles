The plugin will use array_diff on role features and current cluster's features.

This way the role features will remain when the plan temporarly changes for the cluster but still won't escalate to features the cluster doesn't already have.