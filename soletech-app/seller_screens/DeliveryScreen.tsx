import { View, Text, StyleSheet } from "react-native"

export default function DeliveryScreen() {
  return (
    <View style={styles.container}>
      <Text style={styles.title}>Delivery</Text>
      <Text style={styles.placeholder}>No active deliveries</Text>
    </View>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#c4a079",
    justifyContent: "center",
    alignItems: "center",
  },
  title: {
    fontSize: 24,
    fontWeight: "bold",
    color: "#5d4e37",
    marginBottom: 16,
  },
  placeholder: {
    fontSize: 16,
    color: "#8b4513",
  },
})
