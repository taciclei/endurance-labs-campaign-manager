"use client";

import {
  List,
  Datagrid,
  TextField,
  DateField,
  NumberField,
  ChipField,
  FunctionField,
  useRecordContext,
} from "react-admin";
import { Chip } from "@mui/material";

const StatusField = () => {
  const record = useRecordContext();
  if (!record) return null;

  const statusColors: Record<string, "success" | "warning" | "default" | "error"> = {
    active: "success",
    paused: "warning",
    completed: "default",
    draft: "error",
  };

  return (
    <Chip
      label={record.status}
      color={statusColors[record.status] || "default"}
      size="small"
    />
  );
};

export const CampaignList = () => (
  <List
    perPage={25}
    sort={{ field: "createdAt", order: "DESC" }}
    exporter={false}
  >
    <Datagrid rowClick="show" bulkActionButtons={false}>
      <TextField source="name" label="Campagne" />
      <StatusField />
      <NumberField source="totalChannels" label="Canaux" />
      <NumberField source="totalClicks" label="Clics" />
      <DateField source="createdAt" label="Créée le" />
    </Datagrid>
  </List>
);
